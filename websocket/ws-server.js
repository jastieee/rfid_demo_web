/**
 * RFID WebSocket Server
 * Channels:
 *   basic      raw RFID tags
 *   retail     raw RFID tags for retail pages
 *   vehicle    vehicle attendance IN/OUT processing
 *   attendance people attendance IN/OUT processing
 */

const http = require("http");
const { WebSocketServer, WebSocket } = require("ws");

const WS_PORT = process.env.WS_PORT || 8888;
const HTTP_PORT = process.env.WS_VALIDATION_PORT || 8880;
const LARAVEL_URL = process.env.APP_URL || "http://192.168.0.71:8088";

const wss = new WebSocketServer({ port: WS_PORT });

const channels = {
    basic: new Set(),
    retail: new Set(),
    vehicle: new Set(),
    attendance: new Set(),
};

wss.on("connection", (ws) => {
    let joinedChannel = null;

    ws.on("message", (raw) => {
        try {
            const msg = JSON.parse(raw);
            if (msg.type === "subscribe" && channels[msg.channel]) {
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

function broadcast(channel, payload) {
    if (!channels[channel]) return;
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

const httpServer = http.createServer((req, res) => {
    if (req.method === "GET" && req.url === "/health") {
        res.writeHead(200, { "Content-Type": "application/json" });
        res.end(
            JSON.stringify({
                status: "ok",
                clients: {
                    basic: channels.basic.size,
                    retail: channels.retail.size,
                    vehicle: channels.vehicle.size,
                    attendance: channels.attendance.size,
                },
            }),
        );
        return;
    }

    if (req.method === "POST" && req.url === "/push") {
        let body = "";
        req.on("data", (chunk) => (body += chunk));
        req.on("end", async () => {
            try {
                const { tags } = JSON.parse(body);
                if (!Array.isArray(tags) || tags.length === 0) {
                    res.writeHead(200, { "Content-Type": "application/json" });
                    res.end(JSON.stringify({ status: "no_tags" }));
                    return;
                }

                console.log(
                    `[HTTP] Received ${tags.length} tag(s) from Laravel`,
                );

                if (channels.basic.size > 0)
                    broadcast("basic", { type: "tags", tags });
                if (channels.retail.size > 0)
                    broadcast("retail", { type: "tags", tags });

                if (channels.vehicle.size > 0) {
                    for (const tag of tags) processVehicleTag(tag);
                }

                if (channels.attendance.size > 0) {
                    for (const tag of tags) processAttendanceTag(tag);
                }

                res.writeHead(200, { "Content-Type": "application/json" });
                res.end(
                    JSON.stringify({ status: "ok", received: tags.length }),
                );
            } catch (e) {
                console.error("[HTTP] Push error:", e.message);
                res.writeHead(400, { "Content-Type": "application/json" });
                res.end(
                    JSON.stringify({ status: "error", message: e.message }),
                );
            }
        });
        return;
    }

    if (req.method === "GET" && req.url === "/subscribers") {
        res.writeHead(200, { "Content-Type": "application/json" });
        res.end(
            JSON.stringify({
                basic: channels.basic.size,
                retail: channels.retail.size,
                vehicle: channels.vehicle.size,
                attendance: channels.attendance.size,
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

async function processVehicleTag(tag) {
    try {
        const response = await fetchPost(
            `${LARAVEL_URL}/api/attendance/vehicles/process`,
            {
                epc_tag: tag.idHex,
                antenna_no: tag.antenna ?? tag.antenna_no ?? null,
            },
        );

        if (response.status === "ignored") return;

        broadcast("vehicle", { type: "vehicle_event", event: response });
        console.log(
            `[Vehicle] ${response.direction?.toUpperCase() || response.status} — ${response.vehicle?.plate_number || response.message || ""}`,
        );
    } catch (e) {
        console.error("[Vehicle] Process error:", e.message);
    }
}

async function processAttendanceTag(tag) {
    try {
        const response = await fetchPost(
            `${LARAVEL_URL}/api/attendance/people/process`,
            {
                epc_tag: tag.idHex,
                antenna_no: tag.antenna ?? tag.antenna_no ?? null,
            },
        );

        if (response.status === "ignored") return;

        broadcast("attendance", { type: "attendance_event", event: response });
        console.log(
            `[Attendance] ${response.direction?.toUpperCase() || response.status} — ${response.person?.full_name || response.person?.name || response.message || ""}`,
        );
    } catch (e) {
        console.error("[Attendance] Process error:", e.message);
    }
}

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
                "X-WS-Server": "1",
            },
        };

        const request = http.request(options, (response) => {
            let raw = "";
            response.on("data", (chunk) => (raw += chunk));
            response.on("end", () => {
                try {
                    resolve(JSON.parse(raw));
                } catch (e) {
                    reject(
                        new Error(
                            `Invalid JSON from Laravel: ${raw.slice(0, 120)}`,
                        ),
                    );
                }
            });
        });

        request.on("error", reject);
        request.write(body);
        request.end();
    });
}
