<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\AdminRequestNotification;
use App\Rules\TurnstileCheck;
use App\Traits\HandlesMailConfiguration;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    use HandlesMailConfiguration;

    // 1. Tampilkan Halaman Login
    public function showLoginForm()
    {
        return view('auth.login');
    }

    // 4. Tampilkan Halaman Register
    public function showRegisterForm()
    {
        return view('auth.register');
    }

    // 5. Proses Register
    public function register(Request $request)
    {
        // --- Honeypot Check ---
        // Jika field hp_website terisi, berarti bot
        if (! empty($request->hp_website)) {
            // Jangan beritahu bot kalau ketahuan, cukup redirect sukses palsu
            return redirect()->route('login')->with('success', 'Registrasi berhasil! Silakan cek email Anda untuk verifikasi akun sebelum login.');
        }

        // Jika field hp_time terisi terlalu cepat (< 3 detik), kemungkinan bot
        if (! empty($request->hp_time)) {
            $submittedAt = Carbon::createFromTimestamp($request->hp_time);
            $now = Carbon::now();
            if ($submittedAt->diffInSeconds($now) < 3) {
                return redirect()->route('login')->with('success', 'Registrasi berhasil! Silakan cek email Anda untuk verifikasi akun sebelum login.');
            }
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6|confirmed',
            // Cloudflare Turnstile Validation
            'cf-turnstile-response' => ['required', new TurnstileCheck],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => User::ROLE_ADMIN,
            'is_activated' => false,
            'activation_token' => Str::random(60),
        ]);

        // Kirim Email Verifikasi
        try {
            $this->applyMailConfig();

            // Link verifikasi sederhana
            $activationUrl = route('activate.user', ['token' => $user->activation_token]);

            Mail::raw("Halo {$user->name},\n\nTerima kasih telah mendaftar di MikBill System.\n\nKlik link di bawah ini untuk mengaktifkan akun anda:\n{$activationUrl}\n\nSetelah login, Anda dapat melengkapi profil. Namun, fitur manajemen router akan diaktifkan secara manual oleh Superadmin setelah verifikasi akun Anda selesai.\n\nSalam,\nMikBill Team", function ($message) use ($user) {
                $message->to($user->email)->subject('Verifikasi Email Pay BillNesia');
            });

            // Notifikasi Superadmin
            $superadmins = User::where('role', User::ROLE_SUPERADMIN)->get();
            foreach ($superadmins as $super) {
                $super->notify(new AdminRequestNotification([
                    'user_id' => $user->id,
                    'user_name' => $user->name,
                    'type' => 'registration',
                    'message' => "Registrasi baru dari {$user->name} ({$user->email})",
                    'action_url' => route('users.index'),
                ]));
            }
        } catch (\Exception $e) {
            // Log error
        }

        return redirect()->route('login')->with('success', 'Registrasi berhasil! Silakan cek email Anda untuk verifikasi akun sebelum login.');
    }

    // 10. Aktivasi User via Link
    public function activateUser(Request $request, $token)
    {
        $user = User::where('activation_token', $token)->first();

        if (! $user) {
            return redirect()->route('login')->with('error', 'Link aktivasi tidak valid atau sudah digunakan.');
        }

        $user->update([
            'email_verified_at' => now(),
            'activation_token' => null, // Clear token after use
        ]);

        return redirect()->route('login')->with('success', 'Email Anda berhasil diverifikasi! Silakan login. Tunggu aktivasi fitur router dari Superadmin untuk mengelola perangkat.');
    }

    // 6. Tampilkan Halaman Lupa Password
    public function showForgotPasswordForm()
    {
        return view('auth.forgot-password');
    }

    // 7. Proses Kirim Link Reset Password
    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        // Kita buat token manual karena kita butuh kontrol penuh pada mail config
        $user = User::where('email', $request->email)->first();
        if (! $user) {
            // Jangan bocorkan apakah email terdaftar atau tidak.
            return back()->with('success', 'Jika email terdaftar, link reset password telah dikirim.');
        }

        $token = Str::random(60);
        \DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => Hash::make($token), 'created_at' => now()]
        );

        try {
            $this->applyMailConfig();
            $url = route('password.reset', ['token' => $token, 'email' => $user->email]);
            Mail::raw("Anda menerima email ini karena ada permintaan reset password untuk akun Anda.\n\nSilakan klik link berikut untuk mereset password:\n{$url}\n\nLink ini akan kadaluarsa dalam 60 menit.\n\nJika Anda tidak merasa meminta reset password, abaikan email ini.", function ($message) use ($user) {
                $message->to($user->email)->subject('Permintaan Reset Password - Pay BillNesia');
            });
            // Notifikasi Superadmin
            // The original snippet had an `if ($status == Password::RESET_LINK_SENT)` which is not applicable here
            // as we are manually sending the email. The notification should trigger upon successful email send.
            if ($user) { // $user is already defined and checked above, but keeping this for robustness
                $superadmins = User::where('role', User::ROLE_SUPERADMIN)->get();
                foreach ($superadmins as $super) {
                    $super->notify(new AdminRequestNotification([
                        'user_id' => $user->id,
                        'user_name' => $user->name,
                        'type' => 'password_reset',
                        'message' => "Permintaan reset password dari {$user->name}",
                        'action_url' => route('users.index'),
                    ]));
                }
            }

            return back()->with('success', 'Link reset password telah dikirim ke email Anda.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal mengirim email: '.$e->getMessage());
        }
    }

    // 8. Tampilkan Halaman Reset Password
    public function showResetPasswordForm(Request $request, $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->email]);
    }

    // 9. Proses Reset Password Baru
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:6|confirmed',
        ]);

        $reset = \DB::table('password_reset_tokens')->where('email', $request->email)->first();

        if (! $reset || ! Hash::check($request->token, $reset->token)) {
            return back()->withErrors(['email' => 'Token reset password tidak valid atau sudah kadaluarsa.']);
        }

        // Token kedaluwarsa setelah 60 menit.
        $createdAt = Carbon::parse($reset->created_at);
        if ($createdAt->lt(now()->subMinutes(60))) {
            \DB::table('password_reset_tokens')->where('email', $request->email)->delete();

            return back()->withErrors(['email' => 'Token reset password tidak valid atau sudah kadaluarsa.']);
        }

        $user = User::where('email', $request->email)->first();
        $user->update(['password' => Hash::make($request->password)]);

        \DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        return redirect()->route('login')->with('success', 'Password berhasil diubah. Silakan login dengan password baru.');
    }

    // 2. Proses Login
    public function login(Request $request)
    {
        // --- Honeypot Check ---
        // Jika field hp_website terisi, berarti bot
        if (! empty($request->hp_website)) {
            // Jangan beritahu bot kalau ketahuan, cukup redirect sukses palsu
            return redirect()->route('login')->with('success', 'Login berhasil! Selamat datang kembali.');
        }

        // Jika field hp_time terisi terlalu cepat (< 3 detik), kemungkinan bot
        if (! empty($request->hp_time)) {
            $submittedAt = Carbon::createFromTimestamp($request->hp_time);
            $now = Carbon::now();
            if ($submittedAt->diffInSeconds($now) < 3) {
                return redirect()->route('login')->with('success', 'Login berhasil! Selamat datang kembali.');
            }
        }

        // Validasi input
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Rate limit login per email+IP untuk mencegah brute force.
        $throttleKey = 'login:'.sha1(strtolower($request->email).'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return back()->withErrors([
                'email' => 'Terlalu banyak percobaan login. Silakan coba lagi dalam '.RateLimiter::availableIn($throttleKey).' detik.',
            ])->onlyInput('email');
        }

        // Validasi Turnstile terpisah (jangan gabung dengan $credentials agar tidak ikut query ke database)
        $request->validate([
            'cf-turnstile-response' => [new TurnstileCheck],
        ]);

        // Cek ke database (users table)
        if (Auth::attempt($credentials)) {
            RateLimiter::clear($throttleKey);
            $user = Auth::user();

            // Periksa apakah email sudah diverifikasi
            if (! $user->email_verified_at) {
                Auth::logout();

                return back()->with('error', 'Email Anda belum diverifikasi. Silakan klik link verifikasi yang dikirim ke email Anda atau hubungi Superadmin.');
            }

            $request->session()->regenerate();

            return redirect()->route('dashboard.index')->with('success', 'Selamat datang kembali!');
        }

        RateLimiter::hit($throttleKey, 60);

        // Jika gagal
        return back()->withErrors([
            'email' => 'Email atau password salah.',
        ])->onlyInput('email');
    }

    // 3. Proses Logout
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    // 11. Ajukan Aktivasi Router
    public function requestRouterActivation()
    {
        $user = Auth::user();

        // Notifikasi Superadmin
        $superadmins = User::where('role', User::ROLE_SUPERADMIN)->get();
        foreach ($superadmins as $super) {
            $super->notify(new AdminRequestNotification([
                'user_id' => $user->id,
                'user_name' => $user->name,
                'type' => 'router_activation',
                'message' => "Permintaan aktivasi fitur router dari {$user->name}",
                'action_url' => route('users.index'),
            ]));
        }

        return back()->with('success', 'Permintaan aktivasi telah dikirim ke Superadmin. Mohon tunggu proses verifikasi.');
    }

    // 12. Get Notifications (AJAX/Fetch)
    public function getNotifications()
    {
        $notifications = Auth::user()->unreadNotifications;

        return response()->json($notifications);
    }

    // 13. Mark Notifications as Read
    public function markNotificationsRead()
    {
        Auth::user()->unreadNotifications->markAsRead();

        return response()->json(['message' => 'Success']);
    }
}
