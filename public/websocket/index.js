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

const users = new Map(); // userId => ws
const usersLiveMap = new Map(); // usersLiveMap => ws

// function broadcast(userLiveId, payload) {
//   const clients = usersLiveMap.get(userLiveId) || [];

//   for (const client of clients) {
//     if (client.ws.readyState === WebSocket.OPEN) {
//       client.ws.send(JSON.stringify(payload));
//     }
//   }

//   console.log(
//     `📡 [Broadcast] Sent to ${clients.length} clients for userLiveId: ${userLiveId}`
//   );
// }

function broadcast(userLiveId, payload) {
  const clients = usersLiveMap.get(userLiveId) || [];
  const seen = new Set();

  for (const client of clients) {
    if (client.ws.readyState === WebSocket.OPEN) {
      if (!seen.has(client.ws)) {
        client.ws.send(JSON.stringify(payload));
        seen.add(client.ws);
      }
    }
  }

  console.log(
    `📡 [Broadcast] Sent to ${seen.size} unique clients for userLiveId: ${userLiveId}`
  );
}

// Base route
app.get("/", (req, res) => {
  res.send("Hello, Secure World!");
});

wss.on("connection", (ws) => {
  let userId = null;
  let userLiveId = null;

  ws.on("message", async (data) => {
    try {
      const message = JSON.parse(data);
      const messageType = message.type;

      switch (messageType) {
        case "register":
          userId = message.userId;
          users.set(userId, ws);
          console.log(`✅ User registered: ${userId}`);
          ws.send(
            JSON.stringify({ system: `You are registered as ${userId}` })
          );
          break;

        case "private_message":
          const toUser = message.to;
          var text = message.text;
          var message_type = text.message_type;
          const targetSocket = users.get(toUser);

          const form = new FormData();
          form.append("message", text.body);
          form.append("receiver_id", toUser);
          form.append("sender_id", userId);
          form.append("from_id", text.from_id);
          form.append("to_id", text.to_id);
          form.append("chat_id", text.chat_id);
          form.append("body", text.body);
          form.append("reference_id", text.reference_id);
          form.append("attachment", text.attachment);
          form.append("chat_info_id", text.chat_info_id);

          try {
            if (targetSocket && targetSocket.readyState === WebSocket.OPEN) {
              targetSocket.send(
                JSON.stringify({
                  type: messageType,
                  from: userId,
                  text: text,
                })
              );
            } else {
              ws.send(JSON.stringify({ error: "❌ User not connected" }));
              const notifyForm = new FormData();
              notifyForm.append("message", text.body);
              notifyForm.append("receiver_id", toUser);
              notifyForm.append("sender_id", userId);
              notifyForm.append("from_id", text.from_id);
              notifyForm.append("to_id", text.to_id);
              notifyForm.append("chat_id", text.chat_id);
              notifyForm.append("body", text.body);
              notifyForm.append("reference_id", text.reference_id);
              notifyForm.append("attachment", text.attachment);
              notifyForm.append("chat_info_id", text.chat_info_id);

              // Fallback notification
              try {
                let notifyUrl = "";
                switch (message_type) {
                  case "chat":
                    notifyUrl =
                      "https://admin.jyotishrahsya.com/api/send-chat-notification";
                    break;
                  default:
                }

                if (!notifyUrl) {
                  throw new Error(
                    "Notify API URL not defined for message_type: " +
                      message_type
                  );
                }

                const notifyResponse = await axios.post(notifyUrl, notifyForm);
                console.log("🔔 Notification sent:", notifyResponse.data);
              } catch (notifyErr) {
                console.error(
                  "❌ Notification API Error:",
                  notifyErr.response?.data || notifyErr.message
                );
              }
            }
            let apiUrl = "";
            switch (message_type) {
              case "chat":
                apiUrl = "https://admin.jyotishrahsya.com/api/send-message";
                break;
              case "seen":
                apiUrl =
                  "https://admin.jyotishrahsya.com/api/send-seen-message";
                break;

              default:
                apiUrl =
                  "https://admin.jyotishrahsya.com/api/send-admin-message";
            }

            const apiResponse = await axios.post(apiUrl, form, {
              headers: {
                ...form.getHeaders(),
                Authorization:
                  "Bearer 10|gE0t0ETa4loYV9nTbT3hU4Nv8gebawORbPpSI8Vw492b3ec7",
              },
            });

            // ✅ Check if response status is false
            if (apiResponse.data.status === false) {
              console.error(
                "❌ API Error:",
                apiResponse.data.message || "Unknown error"
              );
              ws.send(
                JSON.stringify({
                  error: apiResponse.data.message || "API error occurred",
                })
              );
              return; // Stop further execution
            }
            console.log("📤 Message sent via API:", apiResponse.data);

            const chatImage = apiResponse.data?.chat_image;

            if (chatImage) {
              // console.log("📎 Attachment URL:", chatImage);
              text.attachment = chatImage;
            }
          } catch (apiErr) {
            console.error(
              "❌ API Error:",
              apiErr.response?.data || apiErr.message
            );
          }
          break;

        case "resume":
          var text = message.text;
          const resumeTo = message.to;
          const resumeSocket = users.get(resumeTo);
          const resumeFrom = new FormData();
          resumeFrom.append("communication_id", text.communicationId);
          resumeFrom.append("is_resume", text.is_resume);
          resumeFrom.append("chat_duration", text.chat_duration);

          try {
            // Real-time WebSocket send
            if (resumeSocket && resumeSocket.readyState === WebSocket.OPEN) {
              resumeSocket.send(
                JSON.stringify({
                  type: messageType,
                  text: text,
                })
              );
            } else {
              ws.send(JSON.stringify({ error: "❌ User not connected" }));

              // // Fallback Notification
              try {
                const notifyResumeForm = new FormData();
                notifyResumeForm.append(
                  "communication_id",
                  text.communication_id
                );
                notifyResumeForm.append("is_resume", text.is_resume);
                notifyResumeForm.append("chat_duration", text.chat_duration);

                const notifyUrl =
                  "https://admin.jyotishrahsya.com/api/send-resume-notification";

                const notifyResumeResponse = await axios.post(
                  notifyUrl,
                  notifyResumeForm
                );
                console.log(
                  "🔔  Resume Notification sent:",
                  notifyResumeResponse.data
                );
              } catch (notifyErr) {
                console.error(
                  "❌ Resume Notification API Error:",
                  notifyErr.response?.data || notifyErr.message
                );
              }
            }

            // 🔁 Unified API Call (without switch)
            const apiUrl =
              "https://admin.jyotishrahsya.com/api/communication-request-resume";

            const apiResponse = await axios.post(apiUrl, resumeFrom);

            if (apiResponse.data.status === false) {
              console.error(
                "❌ API Error:",
                apiResponse.data.message || "Unknown error"
              );
              ws.send(
                JSON.stringify({
                  error: apiResponse.data.message || "API error occurred",
                })
              );
              return;
            }
          } catch (apiErr) {
            console.error(
              "❌ API Error:",
              apiErr.response?.data || apiErr.message
            );
          }

          break;

        case "pooja-remedy-send-message":
          // console.log(message);

          var text = message.text;
          const PoojaRemedyTo = message.to;
          const PoojaRemedySocket = users.get(PoojaRemedyTo);
          const PoojaRemedyFrom = new FormData();
          PoojaRemedyFrom.append("receiver_id", PoojaRemedyTo);
          PoojaRemedyFrom.append("sender_id", userId);
          PoojaRemedyFrom.append("from_id", text.from_id);
          PoojaRemedyFrom.append("to_id", PoojaRemedyTo);
          PoojaRemedyFrom.append("chat_id", text.chat_id);
          PoojaRemedyFrom.append("body", text.body);
          PoojaRemedyFrom.append("reference_id", text.reference_id);
          PoojaRemedyFrom.append("attachment", text.attachment);
          PoojaRemedyFrom.append("message_type", text.message_type);
          PoojaRemedyFrom.append("order_pooja_id", text.order_pooja_id);
          PoojaRemedyFrom.append("remedy_order_id", text.remedy_order_id);

          try {
            // Real-time WebSocket send

            if (
              PoojaRemedySocket &&
              PoojaRemedySocket.readyState === WebSocket.OPEN
            ) {
              PoojaRemedySocket.send(
                JSON.stringify({
                  type: messageType,
                  from: userId,
                  text: text,
                })
              );

              console.log(
                `[Pooja Remedy] Message received for: ${PoojaRemedyTo}, text: ${text}`
              );
            } else {
              ws.send(JSON.stringify({ error: "❌ User not connected" }));

              // // Fallback Notification
              try {
                const notifyPoojaRemedyForm = new FormData();
                notifyPoojaRemedyForm.append("receiver_id", PoojaRemedyTo);
                notifyPoojaRemedyForm.append("sender_id", userId);
                notifyPoojaRemedyForm.append("from_id", text.from_id);
                notifyPoojaRemedyForm.append("to_id", PoojaRemedyTo);
                notifyPoojaRemedyForm.append("chat_id", text.chat_id);
                notifyPoojaRemedyForm.append("body", text.body);
                notifyPoojaRemedyForm.append("reference_id", text.reference_id);
                notifyPoojaRemedyForm.append("attachment", text.attachment);
                notifyPoojaRemedyForm.append("message_type", text.message_type);
                notifyPoojaRemedyForm.append(
                  "remedy_order_id",
                  text.remedy_order_id
                );
                notifyPoojaRemedyForm.append(
                  "order_pooja_id",
                  text.order_pooja_id
                );

                const notifyUrl =
                  "https://admin.jyotishrahsya.com/api/send-pooja-remedy-product-notification";

                const notifyPoojaRemedyResponse = await axios.post(
                  notifyUrl,
                  notifyPoojaRemedyForm
                );
                console.log(
                  "🔔  Pooja Remedy Notification sent:",
                  notifyPoojaRemedyResponse.data
                );
              } catch (notifyErr) {
                console.error(
                  "❌ Pooja Remedy Notification API Error:",
                  notifyErr.response?.data || notifyErr.message
                );
              }
            }

            // 🔁 Unified API Call (without switch)
            const apiPoojaRemedyUrl =
              "https://admin.jyotishrahsya.com/api/send-pooja-remedy-product-chat";

            const apiPoojaRemedyResponse = await axios.post(
              apiPoojaRemedyUrl,
              PoojaRemedyFrom
            );

            if (apiPoojaRemedyResponse.data.status === false) {
              console.error(
                "❌ API Error:",
                apiPoojaRemedyResponse.data.message || "Unknown error"
              );
              ws.send(
                JSON.stringify({
                  error:
                    apiPoojaRemedyResponse.data.message || "API error occurred",
                })
              );
              return;
            }
          } catch (apiErr) {
            console.error(
              "❌ API Error:",
              apiErr.response?.data || apiErr.message
            );
          }

          break;

        case "reject":
          const rejectTo = message.to;
          const rejectSocket = users.get(rejectTo);
          var text = message.text;

          const rejectFrom = new FormData();
          rejectFrom.append("communication_id", text.communicationId);

          try {
            // Real-time WebSocket send

            if (typeof text === "string") {
              try {
                text = JSON.parse(text);
              } catch (parseErr) {
                console.warn("⚠ Could not parse message.text as JSON");
                text = {};
              }
            }

            console.log(
              `[reject] Message received for: ${rejectTo}, text: ${text}`
            );
            if (rejectSocket && rejectSocket.readyState === WebSocket.OPEN) {
              rejectSocket.send(
                JSON.stringify({
                  type: messageType,
                  text: text,
                })
              );
            } else {
              ws.send(JSON.stringify({ error: "❌ User not connected" }));

              try {
                const notifyrejectForm = new FormData();
                notifyrejectForm.append(
                  "communication_id",
                  text.communicationId
                );

                const notifyrejectUrl =
                  "https://admin.jyotishrahsya.com/api/reject-notification";

                const notifyrejectResponse = await axios.post(
                  notifyrejectUrl,
                  notifyrejectForm
                );
                console.log(
                  "🔔  Reject Notification sent:",
                  notifyrejectResponse.data
                );
              } catch (notifyErr) {
                console.error(
                  "❌ Reject Notification API Error:",
                  notifyErr.response?.data || notifyErr.message
                );
              }
            }
          } catch (apiErr) {
            console.error(
              "❌ API Error:",
              apiErr.response?.data || apiErr.message
            );
          }

          break;

        case "miss-call":
          try {
            const missCallTo = message.to;
            const missCallSocket = users.get(missCallTo);
            let text = message.text;
            if (typeof text === "string") {
              try {
                text = JSON.parse(text);
              } catch (parseErr) {
                console.warn("⚠ Could not parse message.text as JSON");
                text = {};
              }
            }

            console.log(
              `[miss-call] Message received for: ${missCallTo}, text: ${text}`
            );

            if (
              missCallSocket &&
              missCallSocket.readyState === WebSocket.OPEN
            ) {
              missCallSocket.send(
                JSON.stringify({
                  type: messageType,
                  to: missCallTo,
                  text: text,
                })
              );
              console.log(`[miss-call] Message sent to ${missCallTo}`);
            } else {
              ws.send(JSON.stringify({ error: "❌ User not connected" }));
              try {
                console.log(
                  `[miss-call] Message check ${text.communicationId}}`
                );
                const missCallForm = new FormData();
                missCallForm.append("communication_id", text.communicationId);
                missCallForm.append("user_id", text.user_id);
                const missCallUrl =
                  "https://admin.jyotishrahsya.com/api/miss-call-notification";

                const missCallResponse = await axios.post(
                  missCallUrl,
                  missCallForm
                );
                console.log(
                  "🔔  Miss Call Notification sent:",
                  missCallResponse.data
                );
              } catch (notifyErr) {
                console.error(
                  "❌ Miss Call Notification API Error:",
                  notifyErr.response?.data || notifyErr.message
                );
              }
            }
          } catch (error) {
            console.error(
              `[miss-call] Error handling message: ${error.message}`,
              error
            );
          }
          break;

        case "end":
          const endTo = message.to;
          const endSocket = users.get(endTo);
          var text = message.text;

          const endFrom = new FormData();
          endFrom.append("communication_id", text.communicationId);
          endFrom.append("user_type", text.user_type);

          try {
            // Real-time WebSocket send
            if (endSocket && endSocket.readyState === WebSocket.OPEN) {
              endSocket.send(
                JSON.stringify({
                  type: messageType,
                  text: text,
                })
              );
            } else {
              ws.send(JSON.stringify({ error: "❌ User not connected" }));

              try {
                const notifyendForm = new FormData();
                notifyendForm.append("communication_id", text.communicationId);
                notifyendForm.append("user_type", text.user_type);

                const notifyUrl =
                  "https://admin.jyotishrahsya.com/api/end-chat-notification";

                const notifyendResponse = await axios.post(
                  notifyUrl,
                  notifyendForm
                );
                console.log(
                  "🔔  End Chat Notification sent:",
                  notifyendResponse.data
                );
              } catch (notifyErr) {
                console.error(
                  "❌ End Chat Notification API Error:",
                  notifyErr.response?.data || notifyErr.message
                );
              }
            }

            const apiUrl = "https://admin.jyotishrahsya.com/api/user-end-chat";

            const apiResponse = await axios.post(apiUrl, endFrom);

            if (apiResponse.data.status === false) {
              console.error(
                "❌ API Error:",
                apiResponse.data.message || "Unknown error"
              );
              ws.send(
                JSON.stringify({
                  error: apiResponse.data.message || "API error occurred",
                })
              );
              return;
            }
          } catch (apiErr) {
            console.error(
              "❌ API Error:",
              apiErr.response?.data || apiErr.message
            );
          }

          break;

        case "end-call":
          const endCallTo = message.to;
          const endCallSocket = users.get(endCallTo);
          var text = message.text;

          const endCallFrom = new FormData();
          endCallFrom.append("communication_id", text.communicationId);
          endCallFrom.append("user_type", text.user_type);

          try {
            // Real-time WebSocket send
            if (endCallSocket && endCallSocket.readyState === WebSocket.OPEN) {
              endCallSocket.send(
                JSON.stringify({
                  type: messageType,
                  text: text,
                })
              );
            } else {
              ws.send(JSON.stringify({ error: "❌ User not connected" }));

              try {
                const notifyEndCallForm = new FormData();
                notifyEndCallForm.append(
                  "communication_id",
                  text.communicationId
                );
                notifyEndCallForm.append("user_type", text.user_type);

                const notifyUrl =
                  "https://admin.jyotishrahsya.com/api/end-call-notification";

                const notifyEndCallResponse = await axios.post(
                  notifyUrl,
                  notifyEndCallForm
                );
                console.log(
                  "🔔  End Call Notification sent:",
                  notifyEndCallResponse.data
                );
              } catch (notifyErr) {
                console.error(
                  "❌ End Call Notification API Error:",
                  notifyErr.response?.data || notifyErr.message
                );
              }
            }

            const apiEndCallUrl =
              "https://admin.jyotishrahsya.com/api/user-end-call";

            const apiResponse = await axios.post(apiEndCallUrl, endCallFrom);

            if (apiResponse.data.status === false) {
              console.error(
                "❌ API Error:",
                apiResponse.data.message || "Unknown error"
              );
              ws.send(
                JSON.stringify({
                  error: apiResponse.data.message || "API error occurred",
                })
              );
              return;
            }
          } catch (apiErr) {
            console.error(
              "❌ API Error:",
              apiErr.response?.data || apiErr.message
            );
          }

          break;

        case "next-user":
          try {
            const nextUserTo = message.to;
            const nextUserSocket = users.get(nextUserTo);
            let text = message.text;

            // Try to parse if it's a string
            if (typeof text === "string") {
              try {
                text = JSON.parse(text);
              } catch (parseErr) {
                console.warn("⚠ Could not parse message.text as JSON");
                text = {};
              }
            }

            console.log(
              `[next-user] Message received for: ${nextUserTo}, text: ${text}`
            );

            if (
              nextUserSocket &&
              nextUserSocket.readyState === WebSocket.OPEN
            ) {
              nextUserSocket.send(
                JSON.stringify({
                  type: messageType,
                  to: nextUserTo,
                  text: text,
                })
              );
              console.log(`[next-user] Message sent to ${nextUserTo}`);
            } else {
              ws.send(JSON.stringify({ error: "❌ User not connected" }));
              try {
                const notifyendForm = new FormData();
                notifyendForm.append("communication_id", text.communicationId);
                notifyendForm.append("user_type", text.user_type);

                const notifyUrl =
                  "https://admin.jyotishrahsya.com/api/next-user-notification";

                const notifyendResponse = await axios.post(
                  notifyUrl,
                  notifyendForm
                );
                console.log(
                  "🔔  End Notification sent:",
                  notifyendResponse.data
                );
              } catch (notifyErr) {
                console.error(
                  "❌ End Notification API Error:",
                  notifyErr.response?.data || notifyErr.message
                );
              }
            }
          } catch (error) {
            console.error(
              `[next-user] Error handling message: ${error.message}`,
              error
            );
          }
          break;

        case "user-info":
          try {
            const UserInfoTo = message.to;
            const UserInfoSocket = users.get(UserInfoTo);
            let text = message.text;
            if (typeof text === "string") {
              try {
                text = JSON.parse(text);
              } catch (parseErr) {
                console.warn("⚠ Could not parse message.text as JSON");
                text = {};
              }
            }

            console.log(
              `[user-info] Message received for: ${UserInfoTo}, text: ${text}`
            );

            if (
              UserInfoSocket &&
              UserInfoSocket.readyState === WebSocket.OPEN
            ) {
              UserInfoSocket.send(
                JSON.stringify({
                  type: messageType,
                  to: UserInfoTo,
                  text: text,
                })
              );
              console.log(`[user-info] Message sent to ${UserInfoTo}`);
            } else {
              ws.send(JSON.stringify({ error: "❌ User not connected" }));
              try {
                console.log(
                  `[user-info] Message check ${text.communicationId}}`
                );
                const userInfoForm = new FormData();
                userInfoForm.append("communication_id", text.communicationId);
                userInfoForm.append("type", text.type);
                userInfoForm.append("sendNotification", 1);
                userInfoForm.append("is_direct", text.is_direct);
                const userInfoUrl =
                  "https://admin.jyotishrahsya.com/api/user-info-notification";

                const userInfoResponse = await axios.post(
                  userInfoUrl,
                  userInfoForm
                );
                console.log(
                  "🔔  User Info Notification sent:",
                  userInfoResponse.data
                );
              } catch (notifyErr) {
                console.error(
                  "❌ User Info Notification API Error:",
                  notifyErr.response?.data || notifyErr.message
                );
              }
            }
          } catch (error) {
            console.error(
              `[user-info] Error handling message: ${error.message}`,
              error
            );
          }
          break;

        case "user-info-random":
          try {
            const UserInfoTo = message.to;
            const UserInfoSocket = users.get(UserInfoTo);
            let text = message.text;
            if (typeof text === "string") {
              try {
                text = JSON.parse(text);
              } catch (parseErr) {
                console.warn("⚠ Could not parse message.text as JSON");
                text = {};
              }
            }

            console.log(
              `[user-info-random] Message received for: ${UserInfoTo}, text: ${text}`
            );

            if (
              UserInfoSocket &&
              UserInfoSocket.readyState === WebSocket.OPEN
            ) {
              UserInfoSocket.send(
                JSON.stringify({
                  type: messageType,
                  to: UserInfoTo,
                  text: text,
                })
              );
              console.log(`[user-info-random] Message sent to ${UserInfoTo}`);
            } else {
              ws.send(JSON.stringify({ error: "❌ User not connected" }));
              try {
                console.log(
                  `[user-info-random] Message check ${text.communicationId}}`
                );
                const userInfoForm = new FormData();
                userInfoForm.append("communication_id", text.communicationId);
                userInfoForm.append("type", text.type);
                userInfoForm.append("sendNotification", 1);
                const userInfoUrl =
                  "https://admin.jyotishrahsya.com/api/user-info-random-notification";

                const userInfoResponse = await axios.post(
                  userInfoUrl,
                  userInfoForm
                );
                console.log(
                  "🔔  User Info Random Notification sent:",
                  userInfoResponse.data
                );
              } catch (notifyErr) {
                console.error(
                  "❌ User Info Random Notification API Error:",
                  notifyErr.response?.data || notifyErr.message
                );
              }
            }
          } catch (error) {
            console.error(
              `[user-info-random] Error handling message: ${error.message}`,
              error
            );
          }
          break;

        case "accept-astrologer":
          try {
            const acceptAstrologerTo = message.to;
            const acceptAstrologerSocket = users.get(acceptAstrologerTo);

            // Make sure text is an object
            let text = message.text;

            // Try to parse if it's a string
            if (typeof text === "string") {
              try {
                text = JSON.parse(text);
              } catch (parseErr) {
                console.warn("⚠ Could not parse message.text as JSON");
                text = {};
              }
            }

            console.log(
              `[accept-astrologer] Message received for: ${acceptAstrologerTo}, text:`,
              text
            );

            if (
              acceptAstrologerSocket &&
              acceptAstrologerSocket.readyState === WebSocket.OPEN
            ) {
              acceptAstrologerSocket.send(
                JSON.stringify({
                  type: messageType,
                  to: acceptAstrologerTo,
                  text: text,
                })
              );
              console.log(
                `[accept-astrologer] Message sent to ${acceptAstrologerTo}`
              );
            } else {
              ws.send(JSON.stringify({ error: "❌ User not connected" }));

              try {
                console.log(
                  `[accept-astrologer] Message check ${text.communicationId}`
                );
                const notifyacceptAstrologerForm = new FormData();
                notifyacceptAstrologerForm.append(
                  "communication_id",
                  text.communicationId || ""
                );
                notifyacceptAstrologerForm.append(
                  "accept_by_astrologer",
                  text.accept_by_astrologer || "1"
                );
                console.log("🔔  1");
                const notifyUrl =
                  "https://admin.jyotishrahsya.com/api/accept-astrologer-chat-notification";

                const notifyResponse = await axios.post(
                  notifyUrl,
                  notifyacceptAstrologerForm
                );
                console.log(
                  "🔔 Accept Astrologer Notification sent:",
                  notifyResponse.data
                );
              } catch (notifyErr) {
                console.error(
                  "❌ Accept Astrologer Notification API Error:",
                  notifyErr.response?.data || notifyErr.message
                );
              }
            }
          } catch (error) {
            console.error(
              `[accept-astrologer] Error handling message: ${error.message}`,
              error
            );
          }
          break;

        case "accept-customer":
          try {
            const acceptCustomerTo = message.to;
            const acceptCustomerSocket = users.get(acceptCustomerTo);
            let text = message.text;

            // Try to parse if it's a string
            if (typeof text === "string") {
              try {
                text = JSON.parse(text);
              } catch (parseErr) {
                console.warn("⚠ Could not parse message.text as JSON");
                text = {};
              }
            }

            console.log(
              `[accept-customer] Message received for: ${acceptCustomerTo}, text: ${text}`
            );

            if (
              acceptCustomerSocket &&
              acceptCustomerSocket.readyState === WebSocket.OPEN
            ) {
              acceptCustomerSocket.send(
                JSON.stringify({
                  type: messageType,
                  to: acceptCustomerTo,
                  text: text,
                })
              );
              console.log(
                `[accept-customer] Message sent to ${acceptCustomerTo}`
              );
            } else {
              ws.send(JSON.stringify({ error: "❌ User not connected" }));
              try {
                console.log(
                  `[accept-customer] Message check ${text.communicationId}}`
                );
                const notifyAcceptCustomerForm = new FormData();
                notifyAcceptCustomerForm.append(
                  "communication_id",
                  text.communicationId
                );
                notifyAcceptCustomerForm.append(
                  "accept_by_customer",
                  text.accept_by_customer || "1"
                );

                const notifyAcceptCustomerUrl =
                  "https://admin.jyotishrahsya.com/api/accept-customer-notification";

                const notifyAcceptCustomerResponse = await axios.post(
                  notifyAcceptCustomerUrl,
                  notifyAcceptCustomerForm
                );
                console.log(
                  "🔔  Accept customer Notification sent:",
                  notifyAcceptCustomerResponse.data
                );
              } catch (notifyErr) {
                console.error(
                  "❌ Accept customer Notification API Error:",
                  notifyErr.response?.data || notifyErr.message
                );
              }
            }
          } catch (error) {
            console.error(
              `[accept-customer] Error handling message: ${error.message}`,
              error
            );
          }
          break;

        case "accept-astrologer-call":
          try {
            const aceptAstrologerCallTo = message.to;
            const aceptAstrologerCallSocket = users.get(aceptAstrologerCallTo);
            let text = message.text;

            // Try to parse if it's a string
            if (typeof text === "string") {
              try {
                text = JSON.parse(text);
              } catch (parseErr) {
                console.warn("⚠ Could not parse message.text as JSON");
                text = {};
              }
            }

            console.log(
              `[accept-astrologer-call] Message received for: ${aceptAstrologerCallTo}, text: ${text}`
            );

            if (
              aceptAstrologerCallSocket &&
              aceptAstrologerCallSocket.readyState === WebSocket.OPEN
            ) {
              aceptAstrologerCallSocket.send(
                JSON.stringify({
                  type: messageType,
                  to: aceptAstrologerCallTo,
                  text: text,
                })
              );
              console.log(
                `[accept-astrologer-call] Message sent to ${aceptAstrologerCallTo}`
              );
            } else {
              ws.send(JSON.stringify({ error: "❌ User not connected" }));
              try {
                console.log(
                  `[accept-astrologer-call] Message check ${text.communicationId}}`
                );
                const notifyAceptAstrologerCallForm = new FormData();
                notifyAceptAstrologerCallForm.append(
                  "communication_id",
                  text.communicationId
                );
                notifyAceptAstrologerCallForm.append(
                  "accept_by_astrologer",
                  text.accept_by_astrologer || "1"
                );

                const notifyAceptAstrologerCallUrl =
                  "https://admin.jyotishrahsya.com/api/accept-astrologer-call-notification";

                const notifyAceptAstrologerCallResponse = await axios.post(
                  notifyAceptAstrologerCallUrl,
                  notifyAceptAstrologerCallForm
                );
                console.log(
                  "🔔  Accept Astrologer  Call Notification sent:",
                  notifyAceptAstrologerCallResponse.data
                );
              } catch (notifyErr) {
                console.error(
                  "❌ Accept Astrologer  Call Notification API Error:",
                  notifyErr.response?.data || notifyErr.message
                );
              }
            }
          } catch (error) {
            console.error(
              `[accept-astrologer-call] Error handling message: ${error.message}`,
              error
            );
          }
          break;

        case "accept-customer-call":
          try {
            const acceptCustomerCallTo = message.to;
            const acceptCustomerSocket = users.get(acceptCustomerCallTo);
            let text = message.text;

            // Try to parse if it's a string
            if (typeof text === "string") {
              try {
                text = JSON.parse(text);
              } catch (parseErr) {
                console.warn("⚠ Could not parse message.text as JSON");
                text = {};
              }
            }

            console.log(
              `[accept-customer-call] Message received for: ${acceptCustomerCallTo}, text: ${text}`
            );

            if (
              acceptCustomerSocket &&
              acceptCustomerSocket.readyState === WebSocket.OPEN
            ) {
              acceptCustomerSocket.send(
                JSON.stringify({
                  type: messageType,
                  to: acceptCustomerCallTo,
                  text: text,
                })
              );
              console.log(
                `[accept-customer-call] Message sent to ${acceptCustomerCallTo}`
              );
            } else {
              ws.send(JSON.stringify({ error: "❌ User not connected" }));
              try {
                console.log(
                  `[accept-customer-call] Message check ${text.communicationId}}`
                );
                const notifyAcceptCustomerCallForm = new FormData();
                notifyAcceptCustomerCallForm.append(
                  "communication_id",
                  text.communicationId
                );
                notifyAcceptCustomerCallForm.append(
                  "accept_by_customer",
                  text.accept_by_customer || "1"
                );

                const notifyAcceptCustomerCallUrl =
                  "https://admin.jyotishrahsya.com/api/accept-customer-call-notification";

                const notifyAcceptCustomerCallResponse = await axios.post(
                  notifyAcceptCustomerCallUrl,
                  notifyAcceptCustomerCallForm
                );
                console.log(
                  "🔔  Accept customer  Call Notification sent:",
                  notifyAcceptCustomerCallResponse.data
                );
              } catch (notifyErr) {
                console.error(
                  "❌ Accept customer Call Notification API Error:",
                  notifyErr.response?.data || notifyErr.message
                );
              }
            }
          } catch (error) {
            console.error(
              `[accept-customer-call] Error handling message: ${error.message}`,
              error
            );
          }
          break;

        case "typing":
          const typingTo = message.to;
          const typingSocket = users.get(typingTo);
          var text = message.text;

          if (typingSocket && typingSocket.readyState === WebSocket.OPEN) {
            typingSocket.send(
              JSON.stringify({
                type: messageType,
                to: typingTo,
                text: {
                  from_id: text.from_id,
                  chat_info_id: text.chat_info_id,
                  to_id: text.to_id,
                  user_type: text.user_type,
                  status: text.status,
                },
              })
            );
          }
          break;

        case "cancel":
          try {
            const cancelTo = message.to;
            const cancelSocket = users.get(cancelTo);
            let text = message.text;

            // Try to parse if it's a string
            if (typeof text === "string") {
              try {
                text = JSON.parse(text);
              } catch (parseErr) {
                console.warn("⚠ Could not parse message.text as JSON");
                text = {};
              }
            }

            console.log(
              `[cancel] Message received for: ${cancelTo}, text: ${text}`
            );

            if (cancelSocket && cancelSocket.readyState === WebSocket.OPEN) {
              cancelSocket.send(
                JSON.stringify({
                  type: messageType,
                  to: cancelTo,
                  text: text,
                })
              );
              console.log(`[cancel] Message sent to ${cancelTo}`);
            } else {
              ws.send(JSON.stringify({ error: "❌ User not connected" }));
              // try {
              //   console.log(
              //     `[cancel] Message check ${text.communicationId}}`
              //   );
              //   const notifycancelForm = new FormData();
              //   notifycancelForm.append(
              //     "communication_id",
              //     text.communicationId
              //   );

              //   const notifycancelUrl =
              //     "https://admin.jyotishrahsya.com/api/cancel-notification";

              //   const notifycancelResponse = await axios.post(
              //     notifycancelUrl,
              //     notifycancelForm
              //   );
              //   console.log(
              //     "🔔  Cancel Notification sent:",
              //     notifycancelResponse.data
              //   );
              // } catch (notifyErr) {
              //   console.error(
              //     "❌ Cancel Notification API Error:",
              //     notifyErr.response?.data || notifyErr.message
              //   );
              // }
            }
          } catch (error) {
            console.error(
              `[cancel] Error handling message: ${error.message}`,
              error
            );
          }
          break;

        case "seen-pooja-remedy":
          var text = message.text;
          const SeenPoojaRemedyTo = message.to;
          const SeenPoojaRemedySocket = users.get(SeenPoojaRemedyTo);
          const SeenPoojaRemedyFrom = new FormData();
          SeenPoojaRemedyFrom.append("from_id", text.from_id);
          SeenPoojaRemedyFrom.append("to_id", SeenPoojaRemedyTo);
          SeenPoojaRemedyFrom.append("order_pooja_id", text.order_pooja_id);
          SeenPoojaRemedyFrom.append("remedy_order_id", text.remedy_order_id);

          try {
            // Real-time WebSocket send
            if (
              SeenPoojaRemedySocket &&
              SeenPoojaRemedySocket.readyState === WebSocket.OPEN
            ) {
              SeenPoojaRemedySocket.send(
                JSON.stringify({
                  type: messageType,
                  text: text,
                })
              );
            } else {
              ws.send(JSON.stringify({ error: "❌ User not connected" }));

              // // Fallback Notification
              try {
                const notifySeenPoojaRemedyForm = new FormData();
                notifySeenPoojaRemedyForm.append("from_id", text.from_id);
                notifySeenPoojaRemedyForm.append("to_id", SeenPoojaRemedyTo);
                notifySeenPoojaRemedyForm.append(
                  "order_pooja_id",
                  text.order_pooja_id
                );
                notifySeenPoojaRemedyForm.append(
                  "remedy_order_id",
                  text.remedy_order_id
                );

                const notifySeenPoojaRemedyUrl =
                  "https://admin.jyotishrahsya.com/api/send-pooja-remedy-seen-notification";

                const notifySeenPoojaRemedyResponse = await axios.post(
                  notifySeenPoojaRemedyUrl,
                  notifySeenPoojaRemedyForm
                );
                console.log(
                  "🔔  SeenPoojaRemedy Notification sent:",
                  notifySeenPoojaRemedyResponse.data
                );
              } catch (notifyErr) {
                console.error(
                  "❌ SeenPoojaRemedy Notification API Error:",
                  notifyErr.response?.data || notifyErr.message
                );
              }
            }

            // 🔁 Unified API Call (without switch)
            const apiSeenPoojaRemedyUrl =
              "https://admin.jyotishrahsya.com/api/auth/send-pooja-remedy-seen";

            const apiResponse = await axios.post(
              apiSeenPoojaRemedyUrl,
              SeenPoojaRemedyFrom
            );

            if (apiResponse.data.status === false) {
              console.error(
                "❌ API Error:",
                apiResponse.data.message || "Unknown error"
              );
              ws.send(
                JSON.stringify({
                  error: apiResponse.data.message || "API error occurred",
                })
              );
              return;
            }
          } catch (apiErr) {
            console.error(
              "❌ API Error:",
              apiErr.response?.data || apiErr.message
            );
          }

          break;

        case "pooja-remedy-call":
          try {
            const PoojaRemedyCallTo = message.to;
            const PoojaRemedyCallSocket = users.get(PoojaRemedyCallTo);
            let text = message.text;

            // Try to parse if it's a string
            if (typeof text === "string") {
              try {
                text = JSON.parse(text);
              } catch (parseErr) {
                console.warn("⚠ Could not parse message.text as JSON");
                text = {};
              }
            }

            console.log(
              `[pooja-remedy-call] Message received for: ${PoojaRemedyCallTo}, text: ${text}`
            );

            if (
              PoojaRemedyCallSocket &&
              PoojaRemedyCallSocket.readyState === WebSocket.OPEN
            ) {
              PoojaRemedyCallSocket.send(
                JSON.stringify({
                  type: messageType,
                  to: PoojaRemedyCallTo,
                  text: text,
                })
              );
              console.log(
                `[pooja-remedy-call] Message sent to ${PoojaRemedyCallTo}`
              );
            } else {
              ws.send(JSON.stringify({ error: "❌ User not connected" }));
              try {
                console.log(
                  `[pooja-remedy-call] Message check ${text.communicationId}}`
                );
                const notifyPoojaRemedyCallForm = new FormData();
                notifyPoojaRemedyCallForm.append("product_id", text.pooja_id);
                notifyPoojaRemedyCallForm.append(
                  "customer_id",
                  text.customer_id
                );
                notifyPoojaRemedyCallForm.append(
                  "astrologer_id",
                  text.astrologer_id
                );
                notifyPoojaRemedyCallForm.append("type", text.type);
                notifyPoojaRemedyCallForm.append(
                  "order_pooja_id",
                  text.order_pooja_id
                );

                const notifyPoojaRemedyCallUrl =
                  "https://admin.jyotishrahsya.com/api/pooja-remedy-call-one-to-one-notification";

                const notifyPoojaRemedyCallResponse = await axios.post(
                  notifyPoojaRemedyCallUrl,
                  notifyPoojaRemedyCallForm
                );
                console.log(
                  "🔔  Accept customer Notification sent:",
                  notifyPoojaRemedyCallResponse.data
                );
              } catch (notifyErr) {
                console.error(
                  "❌ Accept customer Notification API Error:",
                  notifyErr.response?.data || notifyErr.message
                );
              }
            }
          } catch (error) {
            console.error(
              `[pooja-remedy-call] Error handling message: ${error.message}`,
              error
            );
          }
          break;

        // 🔮 ASTROLOGER JOIN
        case "astrologer-join": {
          let text = message.text;
          if (typeof text === "string") {
            try {
              text = JSON.parse(text);
            } catch {
              text = { text: message.text };
            }
          }

          const client = {
            ws,
            type: "astrologer",
            userId: message.userId,
            userLiveId: message.userLiveId,
            LiveStreamId: message.LiveStreamId,
            text: text,
          };

          if (!usersLiveMap.has(client.userLiveId)) {
            usersLiveMap.set(client.userLiveId, []);
          }

          usersLiveMap.get(client.userLiveId).push(client);

          console.log(
            `🔮 [JOIN] Astrologer joined | userId: ${client.userId} | LiveStreamId: ${client.LiveStreamId}`
          );

          const payload = {
            type: "astrologer-join",
            userId: client.userId,
            userLiveId: client.userLiveId,
            LiveStreamId: client.LiveStreamId,
            text: text,
            joinedBy: "astrologer",
            timestamp: new Date().toISOString(),
          };

          broadcast(client.userLiveId, payload);
          break;
        }

        // 💬 COMMENT MESSAGE
        case "comment-live": {
          let text = message.text;
          if (typeof text === "string") {
            try {
              text = JSON.parse(text);
            } catch {
              text = { text: message.text };
            }
          }

          const payload = {
            type: "comment-live",
            broadcast: true,
            userId: message.userId,
            userLiveId: message.userLiveId,
            LiveStreamId: message.LiveStreamId,
            text: text,
            senderType: message.senderType || "customer",
            timestamp: new Date().toISOString(),
          };

          console.log(
            `💬 [COMMENT] ${payload.senderType} (${payload.userId}): "${payload.comment}" | LiveStreamId: ${payload.LiveStreamId}`
          );

          broadcast(message.userLiveId, payload);
          break;
        }

        // ❌ USER LEFT
        // case "leave": {
        //   const clients = usersLiveMap.get(message.userLiveId) || [];

        //   const remainingClients = clients.filter((c) => c.ws !== ws);

        //   if (remainingClients.length === 0) {
        //     usersLiveMap.delete(message.userLiveId);
        //     console.log(`❌ [LEAVE] Last user left. userLiveId: ${message.userLiveId} removed.`);
        //   } else {
        //     usersLiveMap.set(message.userLiveId, remainingClients);
        //     console.log(`👋 [LEAVE] User left. userId: ${message.userId} | Remaining: ${remainingClients.length}`);
        //   }

        //   const payload = {
        //     type: "user-left",
        //     userId: message.userId,
        //     userLiveId: message.userLiveId,
        //     LiveStreamId: message.LiveStreamId,
        //     leftBy: message.leftBy || "customer",
        //     timestamp: new Date().toISOString()
        //   };

        //   broadcast(message.userLiveId, payload);
        //   break;
        // }

        case "leave-live": {
          const clients = usersLiveMap.get(message.userLiveId) || [];

          // If the leaver is astrologer, remove all clients under this userLiveId
          if (message.leftBy === "astrologer") {
            usersLiveMap.delete(message.userLiveId);
            console.log(
              `❌ [LEAVE] Astrologer left. All users disconnected from userLiveId: ${message.userLiveId}`
            );

            const payload = {
              type: "user-left",
              userId: message.userId,
              userLiveId: message.userLiveId,
              LiveStreamId: message.LiveStreamId,
              leftBy: "astrologer",
              timestamp: new Date().toISOString(),
            };

            // Broadcast to everyone who was in this stream
            for (const client of clients) {
              if (client.ws.readyState === WebSocket.OPEN) {
                client.ws.send(JSON.stringify(payload));
                client.ws.close(); // force disconnect
              }
            }
          } else {
            // If it's a customer leaving, only remove them
            const remainingClients = clients.filter((c) => c.ws !== ws);

            if (remainingClients.length === 0) {
              usersLiveMap.delete(message.userLiveId);
              console.log(
                `❌ [LEAVE] Last user left. userLiveId: ${message.userLiveId} removed.`
              );
            } else {
              usersLiveMap.set(message.userLiveId, remainingClients);
              console.log(
                `👋 [LEAVE] Customer left. userId: ${message.userId} | Remaining: ${remainingClients.length}`
              );
            }

            const payload = {
              type: "user-left",
              userId: message.userId,
              userLiveId: message.userLiveId,
              LiveStreamId: message.LiveStreamId,
              leftBy: "customer",
              timestamp: new Date().toISOString(),
            };

            broadcast(message.userLiveId, payload);
          }

          break;
        }
        // customer join
        case "customer-join": {
          let text = message.text;
          if (typeof text === "string") {
            try {
              text = JSON.parse(text);
            } catch {
              text = { text: message.text };
            }
          }

          const client = {
            ws,
            type: "customer",
            userId: message.userId,
            userLiveId: message.userLiveId,
            LiveStreamId: message.LiveStreamId,
            text: text,
          };

          // ensure only users of that LiveStreamId are stored
          if (!usersLiveMap.has(client.LiveStreamId)) {
            usersLiveMap.set(client.LiveStreamId, []);
          }

          let clients = usersLiveMap.get(client.LiveStreamId);

          // remove same user if already exists in this stream
          clients = clients.filter((c) => c.userId !== client.userId);
          clients.push(client);

          usersLiveMap.set(client.LiveStreamId, clients);

          console.log(
            `👥 [JOIN] Customer joined | userId: ${client.userId} | LiveStreamId: ${client.LiveStreamId}`
          );

          const payload = {
            type: "customer-join",
            userId: client.userId,
            userLiveId: client.userLiveId,
            LiveStreamId: client.LiveStreamId,
            text: text,
            joinedBy: "customer",
            timestamp: new Date().toISOString(),
          };

          broadcast(client.LiveStreamId, payload);
          break;
        }

        //   case "customer-join": {
        //   let text = message.text;
        //   if (typeof text === "string") {
        //     try {
        //       text = JSON.parse(text);
        //     } catch {
        //       text = { text: message.text };
        //     }
        //   }

        //   const client = {
        //     ws,
        //     type: "customer",
        //     userId: message.userId,
        //     userLiveId: message.userLiveId,
        //     LiveStreamId: message.LiveStreamId,
        //     text: text,
        //   };

        //   if (!usersLiveMap.has(client.userLiveId)) {
        //     usersLiveMap.set(client.userLiveId, []);
        //   }

        //   usersLiveMap.get(client.userLiveId).push(client);

        //   console.log(
        //     `👥 [JOIN] Customer joined | userId: ${client.userId} | LiveStreamId: ${client.LiveStreamId}`
        //   );

        //   const payload = {
        //     type: "customer-join",
        //     userId: client.userId,
        //     userLiveId: client.userLiveId,
        //     LiveStreamId: client.LiveStreamId,
        //     text: text,
        //     joinedBy: "customer",
        //     timestamp: new Date().toISOString(),
        //   };

        //   broadcast(client.userLiveId, payload);
        //   break;
        // }
        case "live-operator": {
          let text = message.text;
          if (typeof text === "string") {
            try {
              text = JSON.parse(text);
            } catch {
              text = { text: message.text };
            }
          }

          const payload = {
            type: "live-operator",
            broadcast: true,
            userId: message.userId,
            userLiveId: message.userLiveId,
            LiveStreamId: message.LiveStreamId,
            text: text,
            senderType: message.senderType || "customer",
            timestamp: new Date().toISOString(),
          };

          console.log(
            `💬 [operator] ${payload.senderType} (${payload.userId}): "${payload.comment}" | LiveStreamId: ${payload.LiveStreamId}`
          );

          broadcast(message.userLiveId, payload);
          break;
        }
        // case "astrologer-live":
        //   userLiveId = message.userLiveId;
        //   userId = message.userId;
        //   if (!userId || !userLiveId) {
        //     ws.send(
        //       JSON.stringify({ error: "❌ User ID and Live ID are required" })
        //     );
        //     return;
        //   }

        //   // usersLiveMap is now a Map<userLiveId, { astrologerId, userLiveId, users: [{userId}][], ws }>
        //   let liveSession = usersLiveMap.get(userLiveId);

        //   if (liveSession) {
        //     // If astrologer is already live, just add customer if not present
        //     const isCustomerPresent = liveSession.users.some(
        //       (u) => u.userId === userId
        //     );
        //     if (!isCustomerPresent) {
        //       liveSession.users.push({ userId });
        //       ws.send(
        //         JSON.stringify({
        //           system: `You joined live session ${userLiveId}`,
        //         })
        //       );
        //     } else {
        //       ws.send(
        //         JSON.stringify({ error: "❌ User already in live session" })
        //       );
        //     }
        //   } else {
        //     // New live session, astrologer starts live
        //     usersLiveMap.set(userLiveId, {
        //       astrologerId: userId,
        //       userLiveId: userLiveId,
        //       users: [{ userId }],
        //       LiveStreamId: message.LiveStreamId, // Placeholder for future use
        //       ws: ws,
        //     });
        //     ws.send(
        //       JSON.stringify({ system: `You are Lived as ${userLiveId}` })
        //     );
        //     console.log(`✅ Astrologer ${userId} started live: ${userLiveId}`);
        //   }
        //   console.log("message---->", message);
        //   console.log(usersLiveMap);
        //   console.log(
        //     `✅ User Live: ${userLiveId} with users:`,
        //     usersLiveMap.get(userLiveId).users
        //   );

        //   break;
        // case "astrologer-end-live":
        //   userLiveId = message.userLiveId;
        //   userId = message.userId;
        //   if (!userId || !userLiveId) {
        //     ws.send(
        //       JSON.stringify({ error: "❌ User ID and Live ID are required" })
        //     );
        //     return;
        //   }
        //   if (usersLiveMap.has(userLiveId)) {
        //     const liveSession = usersLiveMap.get(userLiveId);
        //     if (liveSession.astrologerId === userId) {
        //       // Only the astrologer can end the live session
        //       usersLiveMap.delete(userLiveId);
        //       console.log(`❌ User End Live: ${userLiveId}`);
        //       ws.send(
        //         JSON.stringify({
        //           system: `You are Ended Live as ${userLiveId}`,
        //         })
        //       );
        //     } else {
        //       ws.send(
        //         JSON.stringify({
        //           error: "❌ Only the astrologer can end the live session",
        //         })
        //       );
        //     }
        //   } else {
        //     ws.send(JSON.stringify({ error: "❌ User not found in live map" }));
        //   }
        //   break;
        // case "customer-join-live":
        //   userLiveId = message.userLiveId;
        //   userId = message.userId;
        //   if (!userId || !userLiveId) {
        //     ws.send(
        //       JSON.stringify({ error: "❌ User ID and Live ID are required" })
        //     );
        //     return;
        //   }
        //   if (usersLiveMap.has(userLiveId)) {
        //     const liveSession = usersLiveMap.get(userLiveId);
        //     if (liveSession.users.some((u) => u.userId === userId)) {
        //       ws.send(
        //         JSON.stringify({ error: "❌ User already in live session" })
        //       );
        //     } else {
        //       liveSession.users.push({ userId });
        //       // Maintain a count variable for user_ids
        //       if (!liveSession.userCount) liveSession.userCount = 0;
        //       liveSession.userCount += 1;
        //       ws.send(
        //         JSON.stringify({
        //           system: `You joined live session ${userLiveId}`,
        //           userCount: liveSession.userCount,
        //         })
        //       );
        //     }
        //   } else {
        //     ws.send(JSON.stringify({ error: "❌ Live session not found" }));
        //   }
        //   break;
        // case "customer-leave-live":
        //   userLiveId = message.userLiveId;
        //   userId = message.userId;
        //   if (!userId || !userLiveId) {
        //     ws.send(
        //       JSON.stringify({ error: "❌ User ID and Live ID are required" })
        //     );
        //     return;
        //   }
        //   if (usersLiveMap.has(userLiveId)) {
        //     const liveSession = usersLiveMap.get(userLiveId);
        //     const userIndex = liveSession.users.findIndex(
        //       (u) => u.userId === userId
        //     );
        //     if (userIndex !== -1) {
        //       liveSession.users.splice(userIndex, 1);
        //       ws.send(
        //         JSON.stringify({
        //           system: `You left live session ${userLiveId}`,
        //         })
        //       );
        //       console.log(`✅ User ${userId} left live session ${userLiveId}`);
        //     } else {
        //       ws.send(
        //         JSON.stringify({ error: "❌ User not found in live session" })
        //       );
        //     }
        //   } else {
        //     ws.send(JSON.stringify({ error: "❌ Live session not found" }));
        //   }
        //   break;
        case "comment-live":
          try {
            let text = message.text;
            if (typeof text === "string") {
              try {
                text = JSON.parse(text);
              } catch (parseErr) {
                console.warn("⚠ Could not parse message.text as JSON");
                text = {};
              }
            }
            // Inject userId and userLiveId into the text
            text.userId = message.userId;
            text.userLiveId = message.userLiveId;
            text.LiveStreamId = message.LiveStreamId;

            console.log("[comment-live] Modified text:", text);
            // Broadcast to all users in usersLiveMap for this userLiveId only
            // for (const [otherUserLiveId, clientSocket] of usersLiveMap.entries()) {
            //   if (
            //     otherUserLiveId === message.userLiveId &&
            //     clientSocket.ws.readyState === WebSocket.OPEN
            //   ) {
            //     clientSocket.ws.send(
            //       JSON.stringify({
            //          type: "comment-live",
            //         broadcast: true,
            //         text, // modified text with userId and userLiveId
            //       })
            //     );
            //   }
            // }

            for (const [
              otherUserLiveId,
              clientSocket,
            ] of usersLiveMap.entries()) {
              if (
                clientSocket.LiveStreamId === message.LiveStreamId &&
                clientSocket.ws.readyState === WebSocket.OPEN
              ) {
                clientSocket.ws.send(
                  JSON.stringify({
                    type: "comment-live",
                    broadcast: true,
                    text,
                  })
                );
              }
            }

            // ws.send(
            //   JSON.stringify({
            //     system: `Broadcast sent to all users for new userLiveId ${text.userLiveId}.`,
            //   })
            // );
          } catch (error) {
            console.error(
              `[comment-live] Main handler error: ${error.message}`,
              error
            );
          }
          break;

        case "user-info-live":
          try {
            const UserInfoTo = message.to;
            const UserInfoSocket = users.get(UserInfoTo);
            let text = message.text;
            if (typeof text === "string") {
              try {
                text = JSON.parse(text);
              } catch (parseErr) {
                console.warn("⚠ Could not parse message.text as JSON");
                text = {};
              }
            }

            console.log(
              `[user-info-live] Message received for: ${UserInfoTo}, text: ${text}`
            );

            if (
              UserInfoSocket &&
              UserInfoSocket.readyState === WebSocket.OPEN
            ) {
              UserInfoSocket.send(
                JSON.stringify({
                  type: messageType,
                  to: UserInfoTo,
                  text: text,
                })
              );
              console.log(`[user-info-live] Message sent to ${UserInfoTo}`);
            } else {
              ws.send(JSON.stringify({ error: "❌ User not connected" }));
              try {
                console.log(
                  `[user-info-live] Message check ${text.communicationId}}`
                );
                const userInfoForm = new FormData();
                userInfoForm.append("communication_id", text.communicationId);
                userInfoForm.append("type", text.type);
                const userInfoUrl =
                  "https://admin.jyotishrahsya.com/api/user-info-live-notification";

                const userInfoResponse = await axios.post(
                  userInfoUrl,
                  userInfoForm
                );
                console.log(
                  "🔔  User Info Notification sent:",
                  userInfoResponse.data
                );
              } catch (notifyErr) {
                console.error(
                  "❌ User Info Notification API Error:",
                  notifyErr.response?.data || notifyErr.message
                );
              }
            }
          } catch (error) {
            console.error(
              `[user-info-live] Error handling message: ${error.message}`,
              error
            );
          }
          break;

        case "accept-astrologer-call-live":
          try {
            const AcceptAstrologerCallTo = message.to;
            const AcceptAstrologerSocket = users.get(AcceptAstrologerCallTo);
            let text = message.text;

            // Try to parse if it's a string
            if (typeof text === "string") {
              try {
                text = JSON.parse(text);
              } catch (parseErr) {
                console.warn("⚠ Could not parse message.text as JSON");
                text = {};
              }
            }

            console.log(
              `[accept-astrologer-call-live"] Message received for: ${AcceptAstrologerCallTo}, text: ${text}`
            );

            if (
              AcceptAstrologerSocket &&
              AcceptAstrologerSocket.readyState === WebSocket.OPEN
            ) {
              AcceptAstrologerSocket.send(
                JSON.stringify({
                  type: messageType,
                  to: AcceptAstrologerCallTo,
                  text: text,
                })
              );
              console.log(
                `[accept-astrologer-call-live"] Message sent to ${AcceptAstrologerCallTo}`
              );
            } else {
              // ws.send(JSON.stringify({ error: "❌ User not connected" }));
              // try {
              //   console.log(
              //     `[accept-astrologer-call-live"] Message check ${text.communicationId}}`
              //   );
              //   const notifyAcceptAstrologerCallForm = new FormData();
              //   notifyAcceptAstrologerCallForm.append(
              //     "communication_id",
              //     text.communicationId
              //   );
              //   notifyAcceptAstrologerCallForm.append(
              //     "accept_by_customer",
              //     text.accept_by_customer || "1"
              //   );
              //   const notifyAcceptAstrologerCallUrl =
              //     "https://admin.jyotishrahsya.com/api/accept-astrologer-call-live-notification";
              //   const notifyAcceptAstrologerCallResponse = await axios.post(
              //     notifyAcceptAstrologerCallUrl,
              //     notifyAcceptAstrologerCallForm
              //   );
              //   console.log(
              //     "🔔  Accept astrologer  Call Notification sent:",
              //     notifyAcceptAstrologerCallResponse.data
              //   );
              // } catch (notifyErr) {
              //   console.error(
              //     "❌ Accept astrologer Call Notification API Error:",
              //     notifyErr.response?.data || notifyErr.message
              //   );
              // }
            }
          } catch (error) {
            console.error(
              `[accept-astrologer-call-live"] Error handling message: ${error.message}`,
              error
            );
          }
          break;

        case "user-live-controller":
          try {
            let text = message.text;
            if (typeof text === "string") {
              try {
                text = JSON.parse(text);
              } catch (parseErr) {
                console.warn("⚠ Could not parse message.text as JSON");
                text = {};
              }
            }
            // // Inject userId and userLiveId into the text
            // text.userId = message.userId;
            text.userLiveId = message.userLiveId;
            console.log("[user-live-controller] Modified text:", text);
            // Broadcast to all users in usersLiveMap for this userLiveId only
            for (const [
              otherUserLiveId,
              clientSocket,
            ] of usersLiveMap.entries()) {
              if (
                otherUserLiveId === message.userLiveId &&
                clientSocket.ws.readyState === WebSocket.OPEN
              ) {
                clientSocket.ws.send(
                  JSON.stringify({
                    type: "user-live-controller",
                    broadcast: true,
                    text,
                  })
                );
              }
            }
            ws.send(
              JSON.stringify({
                system: `Broadcast sent to all users for new userLiveId ${text.userLiveId}.`,
              })
            );
          } catch (error) {
            console.error(
              `[user-live-controller] Main handler error: ${error.message}`,
              error
            );
          }
          break;

        default:
        // ws.send(JSON.stringify({ error: "Unknown message type" }));
      }
    } catch (err) {
      console.error("❌ Error:", err.message);
      ws.send(JSON.stringify({ error: "Invalid message format " }));
    }
  });

  ws.on("close", () => {
    if (userId) {
      users.delete(userId);
      console.log(`❌ User disconnected: ${userId}`);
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
  console.log("user connected", users);
});
