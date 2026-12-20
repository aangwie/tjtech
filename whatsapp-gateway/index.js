const {
    default: makeWASocket,
    useMultiFileAuthState,
    DisconnectReason,
    fetchLatestBaileysVersion,
    makeCacheableSignalKeyStore,
} = require("@whiskeysockets/baileys");
const express = require("express");
const qrcode = require("qrcode");
const pino = require("pino");
const cors = require("cors");
const bodyParser = require("body-parser");
const fs = require("fs");
const path = require("path");

const app = express();
const port = process.env.PORT || 3000;
const AUTH_ROOT = path.join(__dirname, "auth");

// ---------------------------------------------------------------------------
// Autentikasi gateway: wajib API key (header X-Gateway-Key atau ?key=).
// ---------------------------------------------------------------------------
const GATEWAY_API_KEY = process.env.GATEWAY_API_KEY || "";
const crypto = require("crypto");

app.use(bodyParser.json({ limit: "256kb" }));
app.use(bodyParser.urlencoded({ limit: "256kb", extended: true }));
// CORS dibatasi; default hanya same-origin. Atur CORS_ORIGIN di env bila perlu.
const allowedOrigin = process.env.CORS_ORIGIN || false;
app.use(cors({ origin: allowedOrigin }));

// ---------------------------------------------------------------------------
// Logging
// ---------------------------------------------------------------------------
const logFile = path.join(__dirname, "gateway.log");
const logStream = fs.createWriteStream(logFile, { flags: "a" });

function logToFile(msg) {
    const timestamp = new Date().toISOString();
    const line = `[${timestamp}] ${msg}`;
    logStream.write(line + "\n");
    console.log(line);
}

// ---------------------------------------------------------------------------
// Multi-session state
// Setiap tenant/superadmin memiliki session id sendiri, contoh: "user-2".
// ---------------------------------------------------------------------------
/**
 * @type {Map<string, {
 *   id: string,
 *   sock: any,
 *   qr: string|null,
 *   status: string,
 *   number: string|null,
 *   starting: boolean,
 *   loggedOut: boolean,
 *   reconnectTimer: any,
 * }>}
 */
const sessions = new Map();

function normalizeSessionId(raw) {
    const value = String(raw || "default").trim();
    const safe = value.replace(/[^a-zA-Z0-9_-]/g, "-").slice(0, 64);
    return safe || "default";
}

function getSessionState(id) {
    if (!sessions.has(id)) {
        sessions.set(id, {
            id,
            sock: null,
            qr: null,
            status: "disconnected",
            number: null,
            starting: false,
            loggedOut: false,
            reconnectTimer: null,
        });
    }
    return sessions.get(id);
}

function authDirFor(id) {
    return path.join(AUTH_ROOT, id);
}

function clearReconnect(state) {
    if (state.reconnectTimer) {
        clearTimeout(state.reconnectTimer);
        state.reconnectTimer = null;
    }
}

function replaceSessionState(id) {
    clearReconnect(sessions.get(id));
    if (sessions.get(id)?.sock) {
        try {
            sessions.get(id).sock.end(undefined);
        } catch (e) {
            /* ignore */
        }
    }
    sessions.delete(id);
    return getSessionState(id);
}

async function startSession(state) {
    if (!state || state.starting || state.status === "connected") {
        return state;
    }

    // Jika sesi sudah punya socket aktif, jangan buat socket baru.
    if (state.sock) {
        return state;
    }

    state.starting = true;
    state.loggedOut = false;
    state.status = "connecting";
    state.qr = null;
    state.number = null;

    const authDir = authDirFor(state.id);

    try {
        fs.mkdirSync(authDir, { recursive: true });

        logToFile(`[${state.id}] Starting WhatsApp session...`);

        const { state: authState, saveCreds } = await useMultiFileAuthState(authDir);

        let version;
        try {
            const latest = await fetchLatestBaileysVersion();
            version = latest.version;
        } catch (e) {
            logToFile(`[${state.id}] fetchLatestBaileysVersion failed: ${e.message}`);
        }

        const sock = makeWASocket({
            version,
            printQRInTerminal: true,
            auth: {
                creds: authState.creds,
                keys: makeCacheableSignalKeyStore(
                    authState.keys,
                    pino({ level: "silent" })
                ),
            },
            logger: pino({ level: "silent" }),
        });

        state.sock = sock;

        sock.ev.on("connection.update", async (update) => {
            const { connection, lastDisconnect, qr } = update;

            if (qr) {
                try {
                    state.qr = await qrcode.toDataURL(qr);
                } catch (e) {
                    logToFile(`[${state.id}] QR generation failed: ${e.message}`);
                }
                state.status = "connecting";
                logToFile(`[${state.id}] QR ready, waiting for scan.`);
            }

            if (connection === "connecting") {
                state.status = "connecting";
            } else if (connection === "close") {
                const statusCode =
                    lastDisconnect?.error?.output?.statusCode ||
                    lastDisconnect?.error?.statusCode;
                const loggedOut =
                    statusCode === DisconnectReason.loggedOut || statusCode === 401;

                state.sock = null;
                state.qr = null;
                state.number = null;
                state.status = "disconnected";
                state.loggedOut = loggedOut;

                logToFile(
                    `[${state.id}] Connection closed. Reason: ${statusCode}, loggedOut: ${loggedOut}`
                );

                if (loggedOut) {
                    try {
                        fs.rmSync(authDir, { recursive: true, force: true });
                    } catch (e) {
                        /* ignore */
                    }
                } else {
                    // Reconnect otomatis dengan jeda agar tidak spam.
                    clearReconnect(state);
                    state.reconnectTimer = setTimeout(() => {
                        state.reconnectTimer = null;
                        if (!state.loggedOut) {
                            startSession(state);
                        }
                    }, 3000);
                }
            } else if (connection === "open") {
                state.status = "connected";
                state.qr = null;
                state.number = sock.user?.id
                    ? String(sock.user.id).split(":")[0].split("@")[0]
                    : null;
                logToFile(`[${state.id}] WhatsApp connected as ${state.number}`);
            }
        });

        sock.ev.on("creds.update", saveCreds);
    } catch (err) {
        logToFile(`[${state.id}] Fatal connection error: ${err.message}`);
        state.sock = null;
        state.status = "disconnected";
    } finally {
        state.starting = false;
    }

    return state;
}

function ensureSession(rawId, autoStart = true) {
    const id = normalizeSessionId(rawId);
    const state = getSessionState(id);

    if (autoStart && !state.loggedOut && !state.sock && !state.starting) {
        startSession(state);
    }

    return state;
}

function sessionSummary(state) {
    return {
        session: state.id,
        status: state.status,
        qr: state.qr,
        number: state.number,
    };
}

// ---------------------------------------------------------------------------
// HTTP server
// ---------------------------------------------------------------------------
const router = express.Router();

// Semua endpoint kecuali health "/" wajib menyertakan API key gateway.
function requireGatewayKey(req, res, next) {
    if (!GATEWAY_API_KEY) {
        return res.status(503).json({ status: false, message: "GATEWAY_API_KEY belum diset di server." });
    }
    const provided = req.header("X-Gateway-Key") || req.query.key || (req.body && req.body.key) || "";
    const a = Buffer.from(String(provided));
    const b = Buffer.from(String(GATEWAY_API_KEY));
    if (a.length !== b.length || !crypto.timingSafeEqual(a, b)) {
        return res.status(401).json({ status: false, message: "Unauthorized" });
    }
    return next();
}

router.get("/", (req, res) => {
    res.setHeader("Content-Type", "text/html");
    res.send(
        `WhatsApp Gateway is running.<br>Sessions: ${sessions.size}<br>Use /status?session=user-2`
    );
});

router.get("/status", requireGatewayKey, (req, res) => {
    const state = ensureSession(req.query.session, true);
    res.json(sessionSummary(state));
});

router.get("/sessions", requireGatewayKey, (req, res) => {
    const list = Array.from(sessions.values()).map(sessionSummary);
    res.json({ status: "ok", sessions: list });
});

router.post("/connect", requireGatewayKey, (req, res) => {
    const id = normalizeSessionId(req.body?.session || req.query.session);

    // Jika sesi sedang logged out, mulai ulang dari state bersih.
    let state = getSessionState(id);
    if (state.loggedOut) {
        state = replaceSessionState(id);
    }

    startSession(state);
    res.json({
        ...sessionSummary(state),
        status: state.status === "disconnected" ? "connecting" : state.status,
    });
});

router.post("/qr", requireGatewayKey, (req, res) => {
    const state = ensureSession(req.body?.session || req.query.session, true);
    res.json(sessionSummary(state));
});

router.post("/send", requireGatewayKey, async (req, res) => {
    const id = normalizeSessionId(req.body?.session || req.query.session);
    const { number, message } = req.body || {};

    if (!number || !message) {
        return res.status(400).json({ status: false, message: "number dan message wajib diisi" });
    }

    const state = ensureSession(id, true);

    if (state.status !== "connected" || !state.sock) {
        return res.status(503).json({
            status: false,
            message: `WhatsApp sesi "${id}" belum terhubung. Buka menu WhatsApp Gateway lalu scan QR.`,
        });
    }

    try {
        const jid = String(number).includes("@s.whatsapp.net")
            ? String(number)
            : `${String(number).replace(/[^0-9]/g, "")}@s.whatsapp.net`;

        await state.sock.sendMessage(jid, { text: message });
        res.json({ status: true, message: "Message sent", session: id });
    } catch (error) {
        logToFile(`[${id}] Send error: ${error.message}`);
        res.status(500).json({ status: false, message: error.message, session: id });
    }
});

router.post("/logout", requireGatewayKey, async (req, res) => {
    const id = normalizeSessionId(req.body?.session || req.query.session);
    const state = getSessionState(id);

    state.loggedOut = true;
    clearReconnect(state);

    try {
        if (state.sock) {
            await state.sock.logout();
        }
    } catch (error) {
        logToFile(`[${id}] Logout error: ${error.message}`);
    }

    try {
        if (state.sock) state.sock.end(undefined);
    } catch (e) {
        /* ignore */
    }

    try {
        fs.rmSync(authDirFor(id), { recursive: true, force: true });
    } catch (e) {
        /* ignore */
    }

    state.sock = null;
    state.qr = null;
    state.number = null;
    state.status = "disconnected";

    logToFile(`[${id}] Session logged out.`);

    res.json({
        status: true,
        message: "Logged out",
        session: id,
        connection: "disconnected",
    });
});

// Daftarkan router di root DAN di /server.js agar kompatibel dengan Base URL
// seperti http://gateway.billnesia.com/server.js
app.use("/", router);
app.use("/server.js", router);

app.use((req, res) => {
    res.status(404).json({ status: false, message: "Endpoint not found" });
});

app.listen(port, () => {
    console.log(`WhatsApp Gateway listening at http://localhost:${port}`);
    console.log(`Base URL yang bisa dipakai: http://<host>:${port} atau http://<host>:${port}/server.js`);

    // Mulai sesi yang sudah pernah punya auth folder, supaya tenant yang sudah
    // scan sebelumnya langsung kembali terhubung tanpa perlu scan ulang.
    try {
        if (fs.existsSync(AUTH_ROOT)) {
            for (const entry of fs.readdirSync(AUTH_ROOT, { withFileTypes: true })) {
                if (entry.isDirectory()) {
                    ensureSession(entry.name, true);
                }
            }
        }
    } catch (e) {
        logToFile(`Failed to restore sessions: ${e.message}`);
    }
});
