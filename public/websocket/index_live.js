const express = require("express");
const https = require("https");
const fs = require("fs");
const WebSocket = require("ws");
const axios = require("axios");
const FormData = require("form-data");

const app = express();

// Load SSL certificate and key
const server = https.createServer(
  {
    key: fs.readFileSync(
      "/etc/letsencrypt/live/admin.jyotishrahsya.com/privkey.pem"
    ),
    cert: fs.readFileSync(
      "/etc/letsencrypt/live/admin.jyotishrahsya.com/fullchain.pem"
    ),
  },
  app
);

const wss = new WebSocket.Server({ server });

const usersLiveMap = new Map(); // usersLiveMap => ws

// Base route
app.get("/", (req, res) => {
  res.send("Hello, Secure World!");
});

wss.on("connection", (ws) => {
  let userLiveId = null;

  ws.on("message", async (data) => {
    try {
      const message = JSON.parse(data);
      const messageType = message.type;

      switch (messageType) {
        case "register":
          userLiveId = message.userLiveId;
          usersLiveMap.set(userLiveId, ws);
          console.log(`✅ User Join Live: ${userLiveId}`);
          ws.send(
            JSON.stringify({ system: `You are Lived as ${userLiveId}` })
          );
          break;

      case "comment-live":
          try {
            const text = message.text;
            console.log(text);
            for (const [otherUserId, clientSocket] of usersLiveMap.entries()) {
              if (
                clientSocket.readyState === WebSocket.OPEN &&
                otherUserId !== userId
              ) {
                clientSocket.send(
                  JSON.stringify({
                    broadcast: true,
                    text,
                  })
                );
              }
            }
            ws.send(JSON.stringify({ system: `Broadcast sent to all users.` }));
          } catch (error) {
            console.error(
              `[comment-live] Main handler error: ${error.message}`,
              error
            );
          }
          break;
        default:
      }
    } catch (err) {
      console.error("❌ Error:", err.message);
      ws.send(JSON.stringify({ error: "Invalid message format " }));
    }
  });

  ws.on("close", () => {
    if (userLiveId) {
      usersLiveMap.delete(userLiveId);
      console.log(`❌ User Live disconnected: ${userLiveId}`);
    }
  });
});

const PORT = 3000; // HTTPS typically runs on port 443
server.listen(PORT, () => {
  console.log(
    `🚀 HTTPS server running at https://admin.jyotishrahsya.com:${PORT}`
  );
  console.log(
    `🚀 Secure WebSocket server running at wss://admin.jyotishrahsya.com:${PORT}`
  );
  console.log("user live connected", usersLiveMap);
});
