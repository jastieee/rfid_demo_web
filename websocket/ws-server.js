/**
 * RFID WebSocket Server
 * ---------------------
 * Runs on WS_PORT (default 8888)
 * Exposes HTTP on WS_VALIDATION_PORT (default 8880) for Laravel to push tags
 *
 * Channels:
 *   basic   — every raw tag read
 *   retail  — every raw tag read (Vue side does item matching)
 *   vehicle — every raw tag read (triggers Laravel vehicle-log processing)
 */

const http = require("http");
const { WebSocketServer, WebSocket } = require("ws");

// ── Config ────────────────────────────────────────────────
const WS_PORT = process.env.WS_PORT || 8888;
const HTTP_PORT = process.env.WS_VALIDATION_PORT || 8880;
const LARAVEL_URL = process.env.APP_URL || "http://192.168.0.71:8088";

// ── WebSocket Server ──────────────────────────────────────
const wss = new WebSocketServer({ port: WS_PORT });

// Map: channel name → Set of WebSocket clients
const channels = {
    basic: new Set(),
    retail: new Set(),
    vehicle: new Set(),
};

wss.on("connection", (ws) => {
    let joinedChannel = null;

    ws.on("message", (raw) => {
        try {
            const msg = JSON.parse(raw);

            // Client sends: { type: "subscribe", channel: "basic" | "retail" | "vehicle" }
            if (msg.type === "subscribe" && channels[msg.channel]) {
                // Leave old channel if re-subscribing
                if (joinedChannel) channels[joinedChannel].delete(ws);

                joinedChannel = msg.channel;
                channels[joinedChannel].add(ws);

                ws.send(
                    JSON.stringify({
                        type: "subscribed",
                        channel: joinedChannel,
                        message: `Joined channel: ${joinedChannel}`,
                    }),
                );

                console.log(
                    `[WS] Client subscribed to '${joinedChannel}' | total: ${channels[joinedChannel].size}`,
                );
            }
        } catch (e) {
            console.error("[WS] Bad message:", e.message);
        }
    });

    ws.on("close", () => {
        if (joinedChannel) {
            channels[joinedChannel].delete(ws);
            console.log(
                `[WS] Client left '${joinedChannel}' | remaining: ${channels[joinedChannel].size}`,
            );
        }
    });

    ws.on("error", (err) => console.error("[WS] Client error:", err.message));
});

console.log(`[WS] WebSocket server running on ws://0.0.0.0:${WS_PORT}`);

// ── Broadcast helper ──────────────────────────────────────
function broadcast(channel, payload) {
    const data = JSON.stringify(payload);
    let sent = 0;
    channels[channel].forEach((client) => {
        if (client.readyState === WebSocket.OPEN) {
            client.send(data);
            sent++;
        }
    });
    if (sent > 0)
        console.log(`[WS] Broadcast '${channel}' → ${sent} client(s)`);
}

// ── HTTP Server (receives pushes from Laravel) ────────────
/**
 * Laravel POSTs to: POST http://localhost:8880/push
 * Body: { tags: [ { idHex, antenna, antenna_no } ] }
 *
 * This server then:
 *  1. Broadcasts all tags to 'basic'
 *  2. Broadcasts all tags to 'retail' (Vue handles item matching)
 *  3. For each tag, POSTs to Laravel /api/vehicle-logs/process
 *     and broadcasts the result to 'vehicle'
 */
const httpServer = http.createServer((req, res) => {
    // ── Health check ──────────────────────────────────────
    if (req.method === "GET" && req.url === "/health") {
        res.writeHead(200, { "Content-Type": "application/json" });
        res.end(
            JSON.stringify({
                status: "ok",
                clients: {
                    basic: channels.basic.size,
                    retail: channels.retail.size,
                    vehicle: channels.vehicle.size,
                },
            }),
        );
        return;
    }

    // ── Tag push from Laravel ─────────────────────────────
    if (req.method === "POST" && req.url === "/push") {
        let body = "";
        req.on("data", (chunk) => (body += chunk));
        req.on("end", async () => {
            try {
                const { tags } = JSON.parse(body);

                if (!Array.isArray(tags) || tags.length === 0) {
                    res.writeHead(200);
                    res.end(JSON.stringify({ status: "no_tags" }));
                    return;
                }

                console.log(
                    `[HTTP] Received ${tags.length} tag(s) from Laravel`,
                );

                // 1. Basic — only if someone is on the Basic Reading page
                if (channels.basic.size > 0) {
                    broadcast("basic", { type: "tags", tags });
                }

                // 2. Retail — only if someone is on the POS page
                if (channels.retail.size > 0) {
                    broadcast("retail", { type: "tags", tags });
                }

                // 3. Vehicle — only if someone is on the Vehicle page
                if (channels.vehicle.size > 0) {
                    for (const tag of tags) {
                        processVehicleTag(tag);
                    }
                }
                res.writeHead(200, { "Content-Type": "application/json" });
                res.end(
                    JSON.stringify({ status: "ok", received: tags.length }),
                );
            } catch (e) {
                console.error("[HTTP] Push error:", e.message);
                res.writeHead(400);
                res.end(
                    JSON.stringify({ status: "error", message: e.message }),
                );
            }
        });
        return;
    }

    // ── Subscriber count — called by Laravel to check active listeners ──
    if (req.method === "GET" && req.url === "/subscribers") {
        res.writeHead(200, { "Content-Type": "application/json" });
        res.end(
            JSON.stringify({
                basic: channels.basic.size,
                retail: channels.retail.size,
                vehicle: channels.vehicle.size,
            }),
        );
        return;
    }

    res.writeHead(404);
    res.end("Not found");
});

httpServer.listen(HTTP_PORT, () => {
    console.log(
        `[HTTP] Push endpoint listening on http://0.0.0.0:${HTTP_PORT}/push`,
    );
});

// ── Vehicle tag processor ─────────────────────────────────
/**
 * Calls Laravel POST /api/vehicle-logs/process with the raw EPC tag.
 * Laravel checks if it's a registered vehicle, determines IN/OUT direction,
 * saves the log, and returns the result.
 * We then broadcast the result to the 'vehicle' channel.
 */
async function processVehicleTag(tag) {
    try {
        const response = await fetchPost(
            `${LARAVEL_URL}/api/vehicle-logs/process`,
            {
                epc_tag: tag.idHex,
                antenna_no: tag.antenna ?? tag.antenna_no ?? null,
            },
        );

        if (response.status === "ignored") return; // not a registered vehicle

        // Broadcast vehicle event to Vue
        broadcast("vehicle", {
            type: "vehicle_event",
            event: response,
        });

        console.log(
            `[Vehicle] ${response.direction?.toUpperCase()} — ${response.vehicle?.plate_number}`,
        );
    } catch (e) {
        console.error("[Vehicle] Process error:", e.message);
    }
}

// ── Simple fetch POST (no node-fetch needed — pure http) ──
function fetchPost(url, data) {
    return new Promise((resolve, reject) => {
        const body = JSON.stringify(data);
        const parsed = new URL(url);

        const options = {
            hostname: parsed.hostname,
            port: parsed.port || 80,
            path: parsed.pathname,
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "Content-Length": Buffer.byteLength(body),
                "X-WS-Server": "1", // so Laravel knows this came from us
            },
        };

        const req = http.request(options, (res) => {
            let raw = "";
            res.on("data", (c) => (raw += c));
            res.on("end", () => {
                try {
                    resolve(JSON.parse(raw));
                } catch (e) {
                    reject(new Error("Invalid JSON from Laravel"));
                }
            });
        });

        req.on("error", reject);
        req.write(body);
        req.end();
    });
}
