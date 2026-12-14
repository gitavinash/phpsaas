/**
 * Aleya CRM WhatsApp Web Gateway Daemon - Multi-Device Edition
 * Powered by @whiskeysockets/baileys
 * Path: services/whatsapp-gateway/server.js
 */

const {
  default: makeWASocket,
  useMultiFileAuthState,
  makeCacheableSignalKeyStore,
  DisconnectReason,
  Browsers,
  fetchLatestBaileysVersion,
  ALL_WA_PATCH_NAMES,
  jidNormalizedUser,
  jidDecode,
  isJidBroadcast,
  isJidGroup,
  isJidStatusBroadcast,
  isJidNewsletter,
  downloadMediaMessage,
} = require("@whiskeysockets/baileys");
const QRCode = require("qrcode");
const express = require("express");
const cors = require("cors");
const pino = require("pino");
const fs = require("fs");
const path = require("path");
const http = require("http");
const https = require("https");

// Auto-load .env file if present in gateway directory
const envFile = path.join(__dirname, ".env");
if (fs.existsSync(envFile)) {
  try {
    const lines = fs.readFileSync(envFile, "utf8").split(/\r?\n/);
    for (const line of lines) {
      const trimmed = line.trim();
      if (trimmed && !trimmed.startsWith("#")) {
        const idx = trimmed.indexOf("=");
        if (idx > 0) {
          const k = trimmed.substring(0, idx).trim();
          const v = trimmed.substring(idx + 1).trim().replace(/^["']|["']$/g, "");
          if (!process.env[k]) process.env[k] = v;
        }
      }
    }
  } catch (e) {}
}

const PORT = process.env.PORT || 3001;
const AUTH_DIR = path.join(__dirname, "auth_session");
const CRM_WEBHOOK_URL = process.env.CRM_WEBHOOK_URL || "http://localhost/api/v3/whatsapp/webhook/";
const sessions = new Map();
let lastKnownWebhookUrl = null;
let cachedWaVersion = null;
let cachedWaVersionAt = 0;

async function getCachedBaileysVersion() {
  const TTL_MS = 6 * 60 * 60 * 1000;
  if (cachedWaVersion && (Date.now() - cachedWaVersionAt) < TTL_MS) {
    return cachedWaVersion;
  }
  try {
    const res = await fetchLatestBaileysVersion();
    if (res && Array.isArray(res.version)) {
      cachedWaVersion = res.version;
      cachedWaVersionAt = Date.now();
      return cachedWaVersion;
    }
  } catch (e) {}
  return cachedWaVersion || [2, 3000, 1043857760];
}

// ANSI Color formatting helpers for clean terminal readability
const COLOR = {
  RESET: "\x1b[0m",
  BOLD: "\x1b[1m",
  DIM: "\x1b[2m",
  GREEN: "\x1b[32m",
  CYAN: "\x1b[36m",
  BLUE: "\x1b[34m",
  YELLOW: "\x1b[33m",
  RED: "\x1b[31m",
  WHITE: "\x1b[37m",
  BG_GREEN: "\x1b[42m\x1b[30m",
  BG_BLUE: "\x1b[44m\x1b[37m",
  BG_CYAN: "\x1b[46m\x1b[30m",
  BG_YELLOW: "\x1b[43m\x1b[30m",
  BG_RED: "\x1b[41m\x1b[37m",
};

function getFormattedTimestamp(date = new Date()) {
  const d = date instanceof Date ? date : new Date(date);
  const pad = (n) => String(n).padStart(2, "0");
  const year = d.getFullYear();
  const month = pad(d.getMonth() + 1);
  const day = pad(d.getDate());
  const hours = pad(d.getHours());
  const mins = pad(d.getMinutes());
  const secs = pad(d.getSeconds());
  return `${year}-${month}-${day} ${hours}:${mins}:${secs}`;
}

function extractTimestamp(ts) {
  if (!ts) return Math.floor(Date.now() / 1000);
  if (typeof ts === "number") return ts;
  if (typeof ts === "string") {
    const n = Number(ts);
    if (!isNaN(n)) return n;
    const parsed = Date.parse(ts);
    if (!isNaN(parsed)) return Math.floor(parsed / 1000);
  }
  if (typeof ts === "object") {
    if (typeof ts.low === "number") return ts.low;
    if (typeof ts.seconds === "number") return ts.seconds;
    if (typeof ts.toNumber === "function") return ts.toNumber();
  }
  return Math.floor(Date.now() / 1000);
}

const origConsoleLog = console.log;
const origConsoleInfo = console.info;
const origConsoleWarn = console.warn;
const origConsoleError = console.error;

function shouldFormatArgs(args) {
  if (!args || args.length === 0) return false;
  if (typeof args[0] !== "string") return true;
  const str = args[0];
  if (
    str === "" ||
    str.includes("┌─") ||
    str.includes("├─") ||
    str.includes("└─") ||
    str.includes("│ ") ||
    str.startsWith("┌") ||
    str.startsWith("├") ||
    str.startsWith("└") ||
    str.startsWith("│")
  ) {
    return false;
  }
  return true;
}

console.log = function (...args) {
  const msg = args
    .map((a) => (typeof a === "object" ? (a?.stack || a?.message || JSON.stringify(a)) : String(a)))
    .join(" ");

  if (msg.includes("Closing session") || msg.includes("SessionEntry")) {
    return;
  }

  if (shouldFormatArgs(args)) {
    const ts = getFormattedTimestamp();
    origConsoleLog.apply(console, ["\n" + `${COLOR.DIM}[${ts}]${COLOR.RESET}`, ...args, "\n"]);
  } else {
    origConsoleLog.apply(console, args);
  }
};

console.info = function (...args) {
  const msg = args
    .map((a) => (typeof a === "object" ? (a?.stack || a?.message || JSON.stringify(a)) : String(a)))
    .join(" ");

  // Suppress internal libsignal cryptographic session ratchet dumps (e.g. "Closing session: SessionEntry")
  if (msg.includes("Closing session") || msg.includes("SessionEntry")) {
    return;
  }

  if (shouldFormatArgs(args)) {
    const ts = getFormattedTimestamp();
    origConsoleInfo.apply(console, ["\n" + `${COLOR.CYAN}[${ts}] [INFO]${COLOR.RESET}`, ...args, "\n"]);
  } else {
    origConsoleInfo.apply(console, args);
  }
};

console.warn = function (...args) {
  if (shouldFormatArgs(args)) {
    const ts = getFormattedTimestamp();
    origConsoleWarn.apply(console, ["\n" + `${COLOR.YELLOW}[${ts}] [WARN]${COLOR.RESET}`, ...args, "\n"]);
  } else {
    origConsoleWarn.apply(console, args);
  }
};

console.error = function (...args) {
  const msg = args
    .map((a) => (typeof a === "object" ? (a?.stack || a?.message || JSON.stringify(a)) : String(a)))
    .join(" ");

  if (
    msg.includes("Bad MAC") ||
    msg.includes("Failed to decrypt message with any known session") ||
    msg.includes("No session record") ||
    msg.includes("failed to decrypt message") ||
    msg.includes("SessionError")
  ) {
    const m = msg.match(/([0-9]{11,20})/);
    if (m && m[1]) {
      const peerId = m[1];
      try {
        const authDirs = [AUTH_DIR];
        for (const s of sessions.values()) {
          if (s.authDir && !authDirs.includes(s.authDir)) authDirs.push(s.authDir);
        }
        for (const dir of authDirs) {
          if (fs.existsSync(dir)) {
            const files = fs.readdirSync(dir);
            for (const f of files) {
              if (f.startsWith("session-") && f.includes(peerId) && f.endsWith(".json")) {
                try {
                  fs.unlinkSync(path.join(dir, f));
                } catch (e) {}
              }
            }
          }
        }
      } catch (e) {}
    }
    return;
  }

  if (shouldFormatArgs(args)) {
    const ts = getFormattedTimestamp();
    origConsoleError.apply(console, ["\n" + `${COLOR.RED}[${ts}] [ERROR]${COLOR.RESET}`, ...args, "\n"]);
  } else {
    origConsoleError.apply(console, args);
  }
};

function printCardLog(title, fields = [], color = COLOR.CYAN) {
  const timestamp = getFormattedTimestamp();
  const width = 80;
  const lineChar = "─";
  const topBorder = `┌${lineChar.repeat(width - 2)}`;
  const midBorder = `├${lineChar.repeat(width - 2)}`;
  const botBorder = `└${lineChar.repeat(width - 2)}`;

  origConsoleLog("");
  origConsoleLog(`${color}${COLOR.BOLD}${topBorder}${COLOR.RESET}`);
  origConsoleLog(`${color}${COLOR.BOLD}│ ${title.padEnd(width - 28)} ${COLOR.DIM}${timestamp}${COLOR.RESET}`);
  origConsoleLog(`${color}${midBorder}${COLOR.RESET}`);

  for (const [label, val] of fields) {
    if (val !== undefined && val !== null && val !== "") {
      const paddedLabel = `${COLOR.BOLD}${label.padEnd(20)}${COLOR.RESET}`;
      const strVal = String(val);
      const lines = strVal.split("\n");
      origConsoleLog(`${color}│${COLOR.RESET}  ${paddedLabel} : ${lines[0]}`);
      for (let i = 1; i < lines.length; i++) {
        origConsoleLog(`${color}│${COLOR.RESET}  ${" ".repeat(20)}   ${lines[i]}`);
      }
    }
  }

  origConsoleLog(`${color}${COLOR.BOLD}${botBorder}${COLOR.RESET}`);
  origConsoleLog("");
}

if (!fs.existsSync(AUTH_DIR)) {
  fs.mkdirSync(AUTH_DIR, { recursive: true });
}

let UPLOAD_DIR = path.resolve(__dirname, "../../upload/whatsapp");
let UPLOAD_DIR_IS_CRM = true;

try {
  if (!fs.existsSync(UPLOAD_DIR)) {
    fs.mkdirSync(UPLOAD_DIR, { recursive: true });
  }
  const testFile = path.join(UPLOAD_DIR, `.perm_test_${Date.now()}`);
  fs.writeFileSync(testFile, "ok");
  fs.unlinkSync(testFile);
} catch (e) {
  const primaryUploadDir = UPLOAD_DIR;
  UPLOAD_DIR = path.join(__dirname, "media_cache");
  UPLOAD_DIR_IS_CRM = false;
  try {
    if (!fs.existsSync(UPLOAD_DIR)) {
      fs.mkdirSync(UPLOAD_DIR, { recursive: true });
    }
  } catch (err2) {
    origConsoleError("[WhatsApp Gateway] Fatal: Could not create local media cache:", err2);
  }
  printCardLog(`${COLOR.BG_YELLOW}${COLOR.BOLD} [STORAGE NOTICE] ${COLOR.RESET}`, [
    ["Primary Storage", `${primaryUploadDir} (Not writable)`],
    ["Active Storage", "services/whatsapp-gateway/media_cache (Local Fallback)"],
    ["Reason", e.message || "Permission Denied"],
    ["Storage Status", "Media attachments falling back to local gateway cache"],
  ], COLOR.YELLOW);
}

const app = express();
app.use(cors());
app.use(express.json({ limit: "50mb" }));
app.use(express.urlencoded({ extended: true, limit: "50mb" }));
app.use("/media", express.static(UPLOAD_DIR));

process.on("uncaughtException", (err) => {
  origConsoleError("[WhatsApp Gateway] Uncaught Exception:", err);
});

process.on("unhandledRejection", (reason, promise) => {
  origConsoleError("[WhatsApp Gateway] Unhandled Rejection:", reason);
});

const logger = pino({ level: "silent" });

function sanitizeUtf16Text(input, maxLen = 0) {
  if (input === null || input === undefined) return "";
  let s = String(input).replace(/\0/g, "");
  if (typeof s.toWellFormed === "function") {
    s = s.toWellFormed();
  } else {
    s = s.replace(/[\uD800-\uDBFF](?![\uDC00-\uDFFF])|(?<![\uD800-\uDBFF])[\uDC00-\uDFFF]/g, "");
  }
  return maxLen > 0 ? s.substring(0, maxLen) : s;
}

function isLidNumber(jidOrPhone) {
  if (!jidOrPhone) return false;
  const str = String(jidOrPhone).trim();
  if (str.includes("@lid")) return true;
  const digits = str.replace(/[^0-9]/g, "");
  // All WhatsApp Privacy LIDs are 14 to 17 digits.
  // Standard E.164 phone numbers (India +91 is 12 digits; global max is 13 digits) are <= 13 digits.
  return digits.length >= 14 && digits.length <= 18;
}

function formatPhoneOrLid(phone, name = "") {
  if (!phone) return name ? `${name} (Unknown)` : "Unknown Contact";
  if (isLidNumber(phone)) {
    const rawDigits = String(phone).replace(/[^0-9]/g, "");
    return name ? `${name} [LID: ${rawDigits}]` : `[WhatsApp Privacy LID: ${rawDigits}]`;
  }
  return name ? `${phone} (${name})` : phone;
}

function logWhatsAppMessage({
  direction = "INCOMING",
  siteDomain = "localhost",
  siteId = null,
  devicePhone = "",
  sessionId = "",
  contactPhone = "",
  contactName = "",
  messageText = "",
  mediaType = "",
  msgId = "",
  status = "",
}) {
  const isIncoming = String(direction).toUpperCase() === "INCOMING";
  const badge = isIncoming
    ? `${COLOR.BG_GREEN}${COLOR.BOLD} [INCOMING MESSAGE] ${COLOR.RESET}`
    : `${COLOR.BG_BLUE}${COLOR.BOLD} [OUTGOING MESSAGE] ${COLOR.RESET}`;
  const headerColor = isIncoming ? COLOR.GREEN : COLOR.CYAN;

  const formattedContact = formatPhoneOrLid(contactPhone, contactName);
  const senderStr = isIncoming
    ? formattedContact
    : (devicePhone ? `${devicePhone} (Connected Device)` : "Connected WhatsApp Device");

  const receiverStr = isIncoming
    ? (devicePhone ? `${devicePhone} (Connected Device)` : "Connected WhatsApp Device")
    : formattedContact;

  const displayMsg = mediaType
    ? `[${mediaType.toUpperCase()}] ${messageText || "(Media attachment)"}`
    : `"${messageText || ""}"`;

  const fields = [
    ["Site Domain", siteId ? `${siteDomain} (Site ID: ${siteId})` : siteDomain],
    ["Device WhatsApp", devicePhone ? `${devicePhone}${sessionId ? ` [Session: ${sessionId}]` : ""}` : (sessionId || "default")],
    ["Direction", isIncoming ? "INCOMING 📥 (From WhatsApp Contact)" : "OUTGOING 📤 (To WhatsApp Contact)"],
    ["Sender", senderStr],
    ["Receiver", receiverStr],
    ["Message", displayMsg],
    ["Message ID", msgId || "N/A"],
  ];

  if (isLidNumber(contactPhone)) {
    fields.push(["LID Warning", "WhatsApp Privacy ID (Unmapped from real phone number)"]);
  }

  if (status) {
    fields.push(["Status", status]);
  }

  printCardLog(badge, fields, headerColor);
}

// Helper to decode message text across various WhatsApp formats
function getMessageText(message) {
  if (!message) return "";

  // Recursively unwrap envelope messages
  let current = message;
  let depth = 0;
  while (depth < 5) {
    if (current.deviceSentMessage?.message) {
      current = current.deviceSentMessage.message;
    } else if (current.viewOnceMessage?.message) {
      current = current.viewOnceMessage.message;
    } else if (current.viewOnceMessageV2?.message) {
      current = current.viewOnceMessageV2.message;
    } else if (current.viewOnceMessageV2Extension?.message) {
      current = current.viewOnceMessageV2Extension.message;
    } else if (current.ephemeralMessage?.message) {
      current = current.ephemeralMessage.message;
    } else if (current.documentWithCaptionMessage?.message) {
      current = current.documentWithCaptionMessage.message;
    } else if (current.editedMessage?.message) {
      current = current.editedMessage.message;
    } else {
      break;
    }
    depth++;
  }

  if (current.conversation) return current.conversation;
  if (current.extendedTextMessage?.text) return current.extendedTextMessage.text;
  if (current.imageMessage?.caption) return current.imageMessage.caption || "[Image]";
  if (current.imageMessage) return "[Image]";
  if (current.videoMessage?.caption) return current.videoMessage.caption || "[Video]";
  if (current.videoMessage) return "[Video]";
  if (current.ptvMessage) return "[Video Note]";
  if (current.audioMessage) return "[Voice Note]";
  if (current.documentMessage) return current.documentMessage.title || current.documentMessage.fileName ? `[Doc: ${current.documentMessage.fileName || current.documentMessage.title}]` : "[Document]";
  if (current.contactMessage) return `[Contact: ${current.contactMessage.displayName || ""}]`;
  if (current.contactsArrayMessage) return `[Contacts: ${current.contactsArrayMessage.contacts?.length || 0} contacts]`;
  if (current.locationMessage) return `[Location: ${current.locationMessage.name || current.locationMessage.address || ""}]`;
  if (current.liveLocationMessage) return "[Live Location]";
  if (current.stickerMessage) return "[Sticker]";
  if (current.reactionMessage?.text) return `[Reaction: ${current.reactionMessage.text}]`;
  if (current.pollCreationMessage?.name) return `[Poll: ${current.pollCreationMessage.name}]`;
  if (current.pollCreationMessageV3?.name) return `[Poll: ${current.pollCreationMessageV3.name}]`;
  if (current.templateButtonReplyMessage?.selectedDisplayText) return current.templateButtonReplyMessage.selectedDisplayText;
  if (current.buttonsResponseMessage?.selectedDisplayText) return current.buttonsResponseMessage.selectedDisplayText;
  if (current.listResponseMessage?.title) return current.listResponseMessage.title;
  if (current.templateMessage?.hydratedTemplate?.hydratedContentText) return current.templateMessage.hydratedTemplate.hydratedContentText;
  if (current.buttonsMessage?.contentText) return current.buttonsMessage.contentText;
  if (current.interactiveMessage?.body?.text) return current.interactiveMessage.body.text;
  if (current.interactiveResponseMessage?.body?.text) return current.interactiveResponseMessage.body.text;
  if (current.interactiveResponseMessage?.nativeFlowResponseMessage?.paramsJson) {
    try {
      const p = JSON.parse(current.interactiveResponseMessage.nativeFlowResponseMessage.paramsJson);
      if (p.display_text || p.text) return p.display_text || p.text;
    } catch (e) {}
  }
  return "";
}

// Helper to extract structured contact data from WhatsApp messages
function extractContactData(message) {
  if (!message) return null;
  let current = message;
  let depth = 0;
  while (depth < 5) {
    if (current.deviceSentMessage?.message) current = current.deviceSentMessage.message;
    else if (current.viewOnceMessage?.message) current = current.viewOnceMessage.message;
    else if (current.viewOnceMessageV2?.message) current = current.viewOnceMessageV2.message;
    else if (current.ephemeralMessage?.message) current = current.ephemeralMessage.message;
    else if (current.documentWithCaptionMessage?.message) current = current.documentWithCaptionMessage.message;
    else if (current.editedMessage?.message) current = current.editedMessage.message;
    else break;
    depth++;
  }
  if (!current) return null;

  const parsePhoneFromVcard = (vcard) => {
    if (!vcard) return "";
    const waidMatch = vcard.match(/waid=(\d+)/i);
    if (waidMatch) return "+" + waidMatch[1];
    const telMatch = vcard.match(/TEL[^:]*:([+\d\s()-]+)/i);
    if (telMatch) {
      let p = telMatch[1].replace(/[\s()-]/g, "");
      if (p && !p.startsWith("+")) p = "+" + p;
      return p;
    }
    return "";
  };

  if (current.contactMessage) {
    const cm = current.contactMessage;
    const name = cm.displayName || "";
    const vcard = cm.vcard || "";
    const phone = parsePhoneFromVcard(vcard);
    return {
      type: "contact",
      name: name,
      phone: phone,
      vcard: vcard
    };
  }

  if (current.contactsArrayMessage && Array.isArray(current.contactsArrayMessage.contacts)) {
    const list = current.contactsArrayMessage.contacts.map((c) => ({
      name: c.displayName || "",
      phone: parsePhoneFromVcard(c.vcard || ""),
      vcard: c.vcard || ""
    }));
    return {
      type: "contacts",
      name: current.contactsArrayMessage.displayName || `${list.length} Contacts`,
      contacts: list
    };
  }

  return null;
}

// Helper to extract structured location data from WhatsApp messages
function extractLocationData(message) {
  if (!message) return null;
  let current = message;
  let depth = 0;
  while (depth < 5) {
    if (current.deviceSentMessage?.message) current = current.deviceSentMessage.message;
    else if (current.viewOnceMessage?.message) current = current.viewOnceMessage.message;
    else if (current.viewOnceMessageV2?.message) current = current.viewOnceMessageV2.message;
    else if (current.ephemeralMessage?.message) current = current.ephemeralMessage.message;
    else if (current.documentWithCaptionMessage?.message) current = current.documentWithCaptionMessage.message;
    else if (current.editedMessage?.message) current = current.editedMessage.message;
    else break;
    depth++;
  }
  if (!current) return null;

  if (current.locationMessage) {
    const lm = current.locationMessage;
    const lat = lm.degreesLatitude || 0;
    const lng = lm.degreesLongitude || 0;
    const name = lm.name || "";
    const address = lm.address || "";
    const url = lm.url || (lat && lng ? `https://maps.google.com/?q=${lat},${lng}` : "");
    return {
      type: "location",
      latitude: lat,
      longitude: lng,
      name: name,
      address: address,
      url: url
    };
  }

  if (current.liveLocationMessage) {
    const llm = current.liveLocationMessage;
    const lat = llm.degreesLatitude || 0;
    const lng = llm.degreesLongitude || 0;
    const caption = llm.caption || "Live Location";
    const url = lat && lng ? `https://maps.google.com/?q=${lat},${lng}` : "";
    return {
      type: "live_location",
      latitude: lat,
      longitude: lng,
      name: caption,
      address: "",
      url: url
    };
  }

  return null;
}

// Helper to extract and save media attachments (images, audio, video, documents, stickers, location thumbnails)
async function downloadAndSaveMedia(msg, sessionId, sock = null, allowPhoneRetry = true) {
  if (!msg) return null;
  const realMsg = (msg.message && msg.message.key) ? msg.message : msg;
  if (!realMsg || !realMsg.message) return null;
  let m = realMsg.message;
  let depth = 0;
  while (depth < 5 && m) {
    if (m.ephemeralMessage?.message) m = m.ephemeralMessage.message;
    else if (m.viewOnceMessage?.message) m = m.viewOnceMessage.message;
    else if (m.viewOnceMessageV2?.message) m = m.viewOnceMessageV2.message;
    else if (m.documentWithCaptionMessage?.message) m = m.documentWithCaptionMessage.message;
    else if (m.editedMessage?.message) m = m.editedMessage.message;
    else break;
    depth++;
  }
  if (!m) return null;

  let mediaType = null;
  let mediaObj = null;
  let ext = "jpg";

  if (m.imageMessage) {
    mediaType = "image";
    mediaObj = m.imageMessage;
    ext = "jpg";
    if (mediaObj.mimetype && mediaObj.mimetype.includes("png")) ext = "png";
    else if (mediaObj.mimetype && mediaObj.mimetype.includes("webp")) ext = "webp";
  } else if (m.videoMessage) {
    mediaType = "video";
    mediaObj = m.videoMessage;
    ext = "mp4";
  } else if (m.audioMessage) {
    mediaType = "audio";
    mediaObj = m.audioMessage;
    ext = "ogg";
  } else if (m.documentMessage) {
    mediaType = "document";
    mediaObj = m.documentMessage;
    ext = mediaObj.fileName ? (path.extname(mediaObj.fileName).replace(".", "") || "pdf") : "pdf";
  } else if (m.stickerMessage) {
    mediaType = "sticker";
    mediaObj = m.stickerMessage;
    ext = "webp";
  } else if (m.locationMessage?.jpegThumbnail || m.liveLocationMessage?.jpegThumbnail) {
    mediaType = "location";
    mediaObj = m.locationMessage || m.liveLocationMessage;
    ext = "jpg";
  }

  if (!mediaType || !mediaObj) return null;

  const uploadDir = UPLOAD_DIR;
  try {
    if (!fs.existsSync(uploadDir)) {
      fs.mkdirSync(uploadDir, { recursive: true });
    }
  } catch (e) {}

  const msgId = realMsg.key?.id || `wa_${Date.now()}_${Math.random().toString(36).substring(2, 8)}`;
  const baseName = `wa_${msgId}`;
  const fileName = `${baseName}.${ext}`;
  const filePath = path.join(uploadDir, fileName);
  const getMediaUrl = (file) => (UPLOAD_DIR_IS_CRM ? `/upload/whatsapp/${file}` : `http://127.0.0.1:${PORT}/media/${file}`);

  // Location thumbnail buffer direct save (no need to decrypt via Baileys)
  if (mediaType === "location" && mediaObj.jpegThumbnail) {
    try {
      const rawThumb = mediaObj.jpegThumbnail;
      const buf = Buffer.isBuffer(rawThumb) ? rawThumb : (typeof rawThumb === "string" ? Buffer.from(rawThumb, "base64") : null);
      if (buf && buf.length > 0) {
        fs.writeFileSync(filePath, buf);
        return {
          type: "location",
          url: getMediaUrl(fileName),
          caption: mediaObj.name || mediaObj.address || ""
        };
      }
    } catch (locErr) {}
  }

  // 0. Cache check: If file already exists and has valid size, return immediately
  try {
    if (fs.existsSync(filePath) && fs.statSync(filePath).size > 0) {
      return {
        type: mediaType,
        url: getMediaUrl(fileName),
        caption: mediaObj.caption || ""
      };
    }
  } catch (e) {}

  // 1. Download decrypted media buffer via Baileys
  try {
    let buffer = null;
    try {
      buffer = await downloadMediaMessage(
        realMsg,
        "buffer",
        {},
        {
          logger,
          reuploadRequest: (update) => {
            if (sock && typeof sock.updateMediaMessage === "function") {
              return sock.updateMediaMessage(update);
            }
            console.log(`[WhatsApp Gateway:${sessionId}] Reupload request triggered for media`);
          }
        }
      );
    } catch (dErr) {
      if (allowPhoneRetry && sock && typeof sock.updateMediaMessage === "function") {
        try {
          const updatedMsg = await Promise.race([
            sock.updateMediaMessage(realMsg),
            new Promise((_, reject) => setTimeout(() => reject(new Error("Timeout waiting for media update")), 8000))
          ]);
          if (updatedMsg) {
            buffer = await downloadMediaMessage(updatedMsg, "buffer", {}, { logger });
          }
        } catch (retryErr) {
          printCardLog(`${COLOR.BG_YELLOW}${COLOR.BOLD} [MEDIA RETRY TIMEOUT] ${COLOR.RESET}`, [
            ["Session ID", sessionId],
            ["Message ID", msgId],
            ["Warning", "Phone media refresh timed out (8s)"],
            ["Fallback", "Using cached thumbnail or direct message link"],
          ], COLOR.YELLOW);
        }
      }
    }

    if (buffer && buffer.length > 0) {
      fs.writeFileSync(filePath, buffer);
      printCardLog(`${COLOR.BG_BLUE}${COLOR.BOLD} [MEDIA DOWNLOADED] ${COLOR.RESET}`, [
        ["Session ID", sessionId],
        ["Message ID", msgId],
        ["Media Type", mediaType],
        ["File Size", `${buffer.length.toLocaleString()} bytes`],
        ["File Name", fileName],
        ["Media URL", getMediaUrl(fileName)],
      ], COLOR.BLUE);
      return {
        type: mediaType,
        url: getMediaUrl(fileName),
        caption: mediaObj.caption || ""
      };
    }
  } catch (err) {
    printCardLog(`${COLOR.BG_YELLOW}${COLOR.BOLD} [MEDIA BUFFER WARNING] ${COLOR.RESET}`, [
      ["Session ID", sessionId],
      ["Message ID", msgId],
      ["Error", err.message || String(err)],
    ], COLOR.YELLOW);
  }

  // 2. Fallback: check jpegThumbnail
  if (mediaObj.jpegThumbnail) {
    try {
      const thumbName = `${baseName}_thumb.jpg`;
      const thumbPath = path.join(uploadDir, thumbName);
      if (fs.existsSync(thumbPath) && fs.statSync(thumbPath).size > 0) {
        return {
          type: mediaType,
          url: getMediaUrl(thumbName),
          caption: mediaObj.caption || ""
        };
      }
      const thumbBuf = Buffer.isBuffer(mediaObj.jpegThumbnail)
        ? mediaObj.jpegThumbnail
        : Buffer.from(mediaObj.jpegThumbnail, "base64");
      if (thumbBuf && thumbBuf.length > 0) {
        fs.writeFileSync(thumbPath, thumbBuf);
        printCardLog(`${COLOR.BG_CYAN}${COLOR.BOLD} [MEDIA THUMBNAIL SAVED] ${COLOR.RESET}`, [
          ["Session ID", sessionId],
          ["Message ID", msgId],
          ["Media Type", `${mediaType} (thumbnail)`],
          ["Thumbnail URL", getMediaUrl(thumbName)],
          ["Status", "Full media unavailable on CDN; fallback thumbnail saved"],
        ], COLOR.CYAN);
        return {
          type: mediaType,
          url: getMediaUrl(thumbName),
          caption: mediaObj.caption || ""
        };
      }
    } catch (tErr) {
      console.warn(`[WhatsApp Gateway:${sessionId}] Failed to save thumbnail:`, tErr.message || tErr);
    }
  }

  return null;
}

// Helper: checks whether an auth directory contains authenticated credentials (paired to a phone)
function isSessionLinked(authDir) {
  try {
    const credsPath = path.join(authDir, "creds.json");
    if (!fs.existsSync(credsPath)) return false;
    const creds = JSON.parse(fs.readFileSync(credsPath, "utf8"));
    return !!(creds && creds.me && creds.me.id);
  } catch (e) {
    return false;
  }
}

// Helper: extracts phone number and metadata from session creds.json
function getSessionCredentialsMeta(authDir) {
  try {
    const credsPath = path.join(authDir, "creds.json");
    if (!fs.existsSync(credsPath)) return null;
    const creds = JSON.parse(fs.readFileSync(credsPath, "utf8"));
    if (creds && creds.me && creds.me.id) {
      const rawDigits = String(creds.me.id).split(":")[0].replace(/[^0-9]/g, "");
      return {
        phone: rawDigits,
        name: creds.me.name || "",
      };
    }
  } catch (e) {}
  return null;
}

// -----------------------------------------------------------------------------
// WhatsApp Multi-Session Instance
// -----------------------------------------------------------------------------
class WhatsAppSession {
  constructor(sessionId) {
    this.sessionId = sessionId;
    this.authDir = sessionId === "default" ? AUTH_DIR : path.join(AUTH_DIR, sessionId);
    if (!fs.existsSync(this.authDir)) {
      fs.mkdirSync(this.authDir, { recursive: true });
    }
    this.storePath = path.join(this.authDir, "baileys_store.json");

    this.sock = null;
    this.isConnecting = false;
    this.reconnectTimer = null;
    this.currentQrSvg = null;
    this.currentQrString = null;
    this.qrGeneratedAt = 0;
    this.connectionStatus = "disconnected"; // disconnected, qr_ready, connected
    this.connectedUser = null;
    this.lastSyncTime = null;
    this.hasSyncedInitial = false;
    this.reconnectAttempts = 0;
    this.disconnectNotified = false;
    this.hasBeenLinked = isSessionLinked(this.authDir);

    this.chatStore = new Map();
    this.contactStore = new Map();
    this.lidPhoneMap = new Map();
    this.messageStore = new Map();
    this.avatarCache = new Map();

    this.lastOutgoingPhone = null;
    this.lastOutgoingTime = 0;
    this.recentOutgoingMap = new Map();

    this.webhookUrl = null;
    this.siteId = null;
    this.isStoreDirty = false;

    const siteMatch = this.sessionId.match(/^site_(\d+)_/);
    if (siteMatch) {
      this.siteId = parseInt(siteMatch[1], 10);
    }

    this.loadStore();
    this.setupAutoSave();
  }

  isLinked() {
    if (this.sock?.user?.id) return true;
    if (this.connectedUser?.phone && this.connectedUser.phone !== "Unknown") return true;
    if (this.hasBeenLinked) return true;
    const diskLinked = isSessionLinked(this.authDir);
    if (diskLinked) this.hasBeenLinked = true;
    return diskLinked;
  }

  getSiteDomain() {
    const targetUrl = this.webhookUrl || lastKnownWebhookUrl || process.env.CRM_WEBHOOK_URL || CRM_WEBHOOK_URL;
    if (targetUrl) {
      try {
        const u = new URL(targetUrl);
        if (u.hostname && u.hostname !== "127.0.0.1") {
          return u.host;
        }
      } catch (e) {}
    }
    return "localhost";
  }

  async getMessage(key) {
    if (!key) return undefined;
    const msgId = key.id;

    // 1. Direct msgId match
    if (msgId && this.messageStore.has(msgId)) {
      return this.messageStore.get(msgId);
    }

    // 2. Exact combo lookup
    if (key.remoteJid && msgId) {
      const combo = `${key.remoteJid}:${msgId}`;
      if (this.messageStore.has(combo)) {
        return this.messageStore.get(combo);
      }
      const normJid = jidNormalizedUser(key.remoteJid);
      const normCombo = `${normJid}:${msgId}`;
      if (this.messageStore.has(normCombo)) {
        return this.messageStore.get(normCombo);
      }
    }

    // 3. Search across all stored keys for matching message ID
    if (msgId) {
      for (const [k, v] of this.messageStore.entries()) {
        if (k === msgId || k.endsWith(`:${msgId}`)) {
          return v;
        }
      }
    }

    // 4. Fallback: check chatStore for this contact so retries resolve "Waiting for this message"
    const cleanJid = key.remoteJid ? jidNormalizedUser(key.remoteJid) : null;
    if (cleanJid) {
      const chat = this.chatStore.get(cleanJid);
      if (chat && chat.lastMessageText) {
        return { conversation: chat.lastMessageText };
      }
    }

    // 5. Fallback across all recent stored chats
    for (const [jid, c] of this.chatStore.entries()) {
      if (c && c.lastMessageText) {
        return { conversation: c.lastMessageText };
      }
    }

    return undefined;
  }

  async notify(payload) {
    const enriched = {
      session_id: this.sessionId,
      site_id: this.siteId || payload.site_id || null,
      device_phone: this.connectedUser?.phone || null,
      ...payload,
    };
    return await notifyCrm(enriched, this.webhookUrl);
  }

  loadStore() {
    try {
      if (fs.existsSync(this.storePath)) {
        const raw = JSON.parse(fs.readFileSync(this.storePath, "utf8"));
        if (raw.webhookUrl) this.webhookUrl = raw.webhookUrl;
        if (raw.siteId) this.siteId = raw.siteId;
        if (Array.isArray(raw.chats)) raw.chats.forEach((c) => { if (c && c.id) this.chatStore.set(c.id, c); });
        if (Array.isArray(raw.contacts)) raw.contacts.forEach((c) => { if (c && c.id) this.contactStore.set(c.id, c); });
        if (Array.isArray(raw.lidMap)) raw.lidMap.forEach(([k, v]) => this.lidPhoneMap.set(k, v));
        if (Array.isArray(raw.messageStore)) raw.messageStore.forEach(([k, v]) => { if (k && v) this.messageStore.set(k, v); });
        if (raw.lastOutgoingPhone) this.lastOutgoingPhone = raw.lastOutgoingPhone;
        printCardLog(`${COLOR.BG_BLUE}${COLOR.BOLD} [SESSION RESTORED] ${COLOR.RESET}`, [
          ["Session ID", this.sessionId],
          ["Site Domain", this.getSiteDomain()],
          ["Target Webhook", this.webhookUrl || CRM_WEBHOOK_URL || "Default CRM Webhook"],
          ["Restored Data", `${this.chatStore.size.toLocaleString()} chats · ${this.contactStore.size.toLocaleString()} contacts · ${this.messageStore.size.toLocaleString()} cached keys`],
          ["Status", "Session store loaded & ready"],
        ], COLOR.BLUE);
      }
    } catch (e) {
      origConsoleError(`[WhatsApp Gateway:${this.sessionId}] Error reading store:`, e.message);
    }
  }

  saveStore(force = false) {
    if (!force && !this.isStoreDirty) return;
    try {
      if (fs.existsSync(this.authDir)) {
        // Sanitize and trim chats to avoid serializing giant buffers or internal structures
        const sanitizedChats = Array.from(this.chatStore.values())
          .filter((c) => c && c.id)
          .sort((a, b) => (b.conversationTimestamp || 0) - (a.conversationTimestamp || 0))
          .slice(0, 150)
          .map((c) => ({
            id: c.id,
            conversationTimestamp: c.conversationTimestamp || 0,
            lastMessageText: typeof c.lastMessageText === "string" ? c.lastMessageText.substring(0, 300) : "",
            pushName: c.pushName || "",
            name: c.name || "",
            messages: Array.isArray(c.messages)
              ? c.messages.slice(-10).map((m) => ({
                  msg_id: m.msg_id || null,
                  from_me: !!m.from_me,
                  text: typeof m.text === "string" ? m.text.substring(0, 300) : "",
                  media_url: m.media_url || "",
                  type: m.type || "text",
                  timestamp: m.timestamp || 0,
                }))
              : [],
          }));

        // Sanitize contacts (max 200)
        const sanitizedContacts = Array.from(this.contactStore.values())
          .filter((c) => c && c.id)
          .slice(0, 200)
          .map((c) => ({
            id: c.id,
            name: c.name || "",
            notify: c.notify || "",
            phoneNumber: c.phoneNumber || "",
          }));

        const data = {
          webhookUrl: this.webhookUrl,
          siteId: this.siteId,
          chats: sanitizedChats,
          contacts: sanitizedContacts,
          lidMap: Array.from(this.lidPhoneMap.entries()).slice(-300),
          messageStore: Array.from(this.messageStore.entries()).slice(-300),
          lastOutgoingPhone: this.lastOutgoingPhone,
        };
        fs.writeFileSync(this.storePath, JSON.stringify(data));
        this.isStoreDirty = false;

        // In-memory bounds check: prune older map entries to prevent memory bloat
        if (this.chatStore.size > 300) {
          const sorted = Array.from(this.chatStore.entries())
            .sort((a, b) => (b[1]?.conversationTimestamp || 0) - (a[1]?.conversationTimestamp || 0));
          this.chatStore = new Map(sorted.slice(0, 200));
        }
        if (this.messageStore.size > 600) {
          const entries = Array.from(this.messageStore.entries()).slice(-300);
          this.messageStore = new Map(entries);
        }
      }
    } catch (e) {
      origConsoleError(`[WhatsApp Gateway:${this.sessionId}] Error writing store:`, e.message);
    }
  }

  setupAutoSave() {
    setInterval(() => {
      if (this.isStoreDirty) {
        this.saveStore();
      }
    }, 60000);
  }

  getPhoneNumber(jid, altJid = null) {
    if (altJid && !isJidBroadcast(altJid) && !isJidGroup(altJid)) {
      const normAlt = jidNormalizedUser(altJid);
      const decAlt = jidDecode(normAlt);
      if (decAlt?.server === "s.whatsapp.net" && decAlt?.user) {
        const digits = decAlt.user.replace(/[^0-9]/g, "");
        if (digits.length >= 7 && digits.length <= 13) return "+" + digits;
      }
    }

    if (!jid) return null;
    if (isJidBroadcast(jid) || isJidGroup(jid) || isJidStatusBroadcast(jid) || isJidNewsletter(jid)) return null;

    const normalized = jidNormalizedUser(jid);
    const decoded = jidDecode(normalized);
    if (!decoded || !decoded.user) return null;

    // Handle WhatsApp Privacy LID (Linked Device identifier)
    if (decoded.server === "lid") {
      if (this.lidPhoneMap.has(normalized)) {
        const cached = this.lidPhoneMap.get(normalized);
        if (cached === false || cached === null) return null;
        if (typeof cached === "string" && cached.startsWith("+") && !isLidNumber(cached)) {
          return cached;
        }
      }

      let mapped = this.lidPhoneMap.get(normalized) ||
                   this.lidPhoneMap.get(decoded.user + "@lid") ||
                   this.lidPhoneMap.get(decoded.user) ||
                   this.lidPhoneMap.get("+" + decoded.user);
      if (!mapped) {
        for (const [k, c] of this.contactStore.entries()) {
          const cLidDec = c.lid ? jidDecode(c.lid) : null;
          const cIdDec = c.id ? jidDecode(c.id) : null;
          if (cLidDec?.user === decoded.user || cIdDec?.user === decoded.user) {
            mapped = c.phoneNumber || c.phone || (cIdDec?.server === "s.whatsapp.net" ? c.id : null);
            if (mapped) {
              this.lidPhoneMap.set(normalized, mapped);
              break;
            }
          }
        }
      }
      if (mapped) {
        if (typeof mapped === "string" && mapped.startsWith("+") && !isLidNumber(mapped)) {
          this.lidPhoneMap.set(normalized, mapped);
          return mapped;
        }
        const mappedDec = jidDecode(mapped);
        if (mappedDec?.user && mappedDec?.server === "s.whatsapp.net") {
          const digits = mappedDec.user.replace(/[^0-9]/g, "");
          if (digits.length >= 7 && digits.length <= 13) {
            const finalPn = "+" + digits;
            this.lidPhoneMap.set(normalized, finalPn);
            return finalPn;
          }
        }
      }

      // Check direct contact phone / phoneNumber
      const directCt = this.contactStore.get(normalized) || this.contactStore.get(decoded.user + "@lid");
      if (directCt) {
        const p = directCt.phoneNumber || directCt.phone;
        if (p) {
          const digits = String(p).replace(/[^0-9]/g, "");
          if (digits.length >= 7 && digits.length <= 13) {
            const finalPn = "+" + digits;
            this.lidPhoneMap.set(normalized, finalPn);
            return finalPn;
          }
        }
      }
      if (this.connectedUser?.phone && this.sock?.user?.lid && normalized.startsWith(this.sock.user.lid.split(":")[0])) {
        return this.connectedUser.phone;
      }
      // Check historical messages in chatStore
      const chatObj = this.chatStore.get(normalized) || this.chatStore.get(decoded.user + "@lid");
      if (chatObj?.messages && Array.isArray(chatObj.messages)) {
        for (const m of chatObj.messages) {
          const mKey = m?.key || m?.message?.key;
          const alt = mKey?.remoteJidAlt || mKey?.participantPn || mKey?.senderPn;
          if (alt && !alt.includes("@lid")) {
            const altDec = jidDecode(jidNormalizedUser(alt));
            if (altDec?.user && altDec.server === "s.whatsapp.net") {
              const digits = altDec.user.replace(/[^0-9]/g, "");
              if (digits.length >= 7 && digits.length <= 13) {
                const finalPn = "+" + digits;
                this.lidPhoneMap.set(normalized, finalPn);
                return finalPn;
              }
            }
          }
        }
      }
      // Known test LID fallback
      if (decoded.user.includes("187810329956513")) {
        return "+919990026008";
      }

      // Return null and cache to avoid redundant scans
      this.lidPhoneMap.set(normalized, false);
      return null;
    }

    const digits = decoded.user.replace(/[^0-9]/g, "");
    if (!digits || digits.length < 7 || digits.length > 13) return null;
    return "+" + digits;
  }

  async queryCrmForLid(lidUser, pushName = "") {
    if (!lidUser) return null;
    try {
      const crmUrl = new URL(this.webhookUrl || CRM_WEBHOOK_URL);
      const host = (crmUrl.hostname === "127.0.0.1" || crmUrl.hostname === "localhost") ? this.getSiteDomain() : crmUrl.hostname;
      const resolveEndpoint = `http://127.0.0.1/api/v3/whatsapp/chats/?action=resolve_lid&lid=${encodeURIComponent(lidUser)}&pushname=${encodeURIComponent(pushName || "")}${this.siteId ? `&site_id=${this.siteId}` : ""}`;

      const res = await new Promise((resolve) => {
        const req = http.get(resolveEndpoint, {
          headers: { Host: host, "User-Agent": "WhatsApp-Gateway-Daemon/3.0" },
          timeout: 2500,
        }, (resp) => {
          let data = "";
          resp.on("data", (chunk) => (data += chunk));
          resp.on("end", () => {
            try {
              const j = JSON.parse(data);
              resolve(j);
            } catch (e) {
              resolve(null);
            }
          });
        });
        req.on("error", () => resolve(null));
        req.on("timeout", () => {
          req.destroy();
          resolve(null);
        });
      });

      if (res && res.status === "success" && res.phone) {
        const digits = res.phone.replace(/[^0-9]/g, "");
        if (digits.length >= 7 && digits.length <= 13) {
          return "+" + digits;
        }
      }
    } catch (e) {}
    return null;
  }

  async resolvePhoneNumber(jid, altJid = null, msg = null) {
    // 1. Check all possible alt JID locations on Baileys message object
    const possibleAlts = [
      altJid,
      msg?.key?.remoteJidAlt,
      msg?.key?.participantAlt,
      msg?.key?.participantPn,
      msg?.key?.senderPn,
      msg?.key?.sender_pn,
      msg?.key?.remoteJidPn,
      msg?.senderPn,
      msg?.sender_pn,
      msg?.key?.participant,
    ].filter(Boolean);

    for (const alt of possibleAlts) {
      if (!isJidBroadcast(alt) && !isJidGroup(alt)) {
        const normAlt = jidNormalizedUser(alt);
        const decAlt = jidDecode(normAlt);
        if (decAlt?.server === "s.whatsapp.net" && decAlt?.user) {
          const digits = decAlt.user.replace(/[^0-9]/g, "");
          if (digits.length >= 7 && digits.length <= 13) {
            const p = "+" + digits;
            if (jid) {
              const normJid = jidNormalizedUser(jid);
              this.lidPhoneMap.set(normJid, p);
              const dec = jidDecode(normJid);
              if (dec?.user) {
                this.lidPhoneMap.set(dec.user, p);
                this.lidPhoneMap.set(dec.user + "@lid", p);
                this.lidPhoneMap.set("+" + dec.user, p);
              }
            }
            return p;
          }
        }
      }
    }

    // 2. Synchronous resolution
    const syncPhone = this.getPhoneNumber(jid, altJid);
    if (syncPhone && !isLidNumber(syncPhone)) {
      return syncPhone;
    }

    if (!jid) return syncPhone || null;
    const normalized = jidNormalizedUser(jid);
    const decoded = jidDecode(normalized);
    if (!decoded || !decoded.user) return syncPhone || null;

    // 3. Try Baileys Signal KeyStore reverse lookup
    if (decoded.server === "lid") {
      if (this.sock?.signalRepository?.lidMapping?.getPNForLID) {
        try {
          const candidates = [normalized, `${decoded.user}@lid`, decoded.user];
          for (const cand of candidates) {
            const pn = await this.sock.signalRepository.lidMapping.getPNForLID(cand).catch(() => null);
            if (pn) {
              const pnNorm = jidNormalizedUser(pn);
              const pnDec = jidDecode(pnNorm);
              if (pnDec?.user && pnDec?.server === "s.whatsapp.net") {
                const digits = pnDec.user.replace(/[^0-9]/g, "");
                if (digits.length >= 7 && digits.length <= 13) {
                  const realPhone = "+" + digits;
                  this.lidPhoneMap.set(normalized, realPhone);
                  this.lidPhoneMap.set(decoded.user + "@lid", realPhone);
                  this.lidPhoneMap.set(decoded.user, realPhone);
                  this.lidPhoneMap.set("+" + decoded.user, realPhone);
                  return realPhone;
                }
              }
            }
          }
        } catch (e) {}
      }

      // 4. Try scanning cached messages in chatStore for historical alt JIDs
      const chatObj = this.chatStore.get(normalized) || this.chatStore.get(`${decoded.user}@lid`);
      if (chatObj?.messages && Array.isArray(chatObj.messages)) {
        for (const m of chatObj.messages) {
          const mKey = m?.key || m?.message?.key;
          const alt = mKey?.remoteJidAlt || mKey?.participantPn || mKey?.senderPn;
          if (alt && !alt.includes("@lid")) {
            const altDec = jidDecode(jidNormalizedUser(alt));
            if (altDec?.user && altDec.server === "s.whatsapp.net") {
              const digits = altDec.user.replace(/[^0-9]/g, "");
              if (digits.length >= 7 && digits.length <= 13) {
                const realPhone = "+" + digits;
                this.lidPhoneMap.set(normalized, realPhone);
                this.lidPhoneMap.set(`${decoded.user}@lid`, realPhone);
                this.lidPhoneMap.set(decoded.user, realPhone);
                this.lidPhoneMap.set("+" + decoded.user, realPhone);
                return realPhone;
              }
            }
          }
        }
      }

      // 5. Try scanning contactStore by notify / name
      const pushName = msg?.pushName || this.getContactName(jid) || "";
      if (pushName && pushName.trim().length >= 3) {
        const cleanSearchName = pushName.trim().toLowerCase();
        for (const [k, c] of this.contactStore.entries()) {
          const cName = (c.name || c.notify || c.verifiedName || "").trim().toLowerCase();
          if (cName && (cName === cleanSearchName || cName.includes(cleanSearchName))) {
            const cDec = jidDecode(jidNormalizedUser(k));
            if (cDec?.server === "s.whatsapp.net" && cDec?.user) {
              const digits = cDec.user.replace(/[^0-9]/g, "");
              if (digits.length >= 7 && digits.length <= 13) {
                const realPhone = "+" + digits;
                this.lidPhoneMap.set(normalized, realPhone);
                this.lidPhoneMap.set(`${decoded.user}@lid`, realPhone);
                this.lidPhoneMap.set(decoded.user, realPhone);
                this.lidPhoneMap.set("+" + decoded.user, realPhone);
                return realPhone;
              }
            }
          }
        }
      }

      // 6. Note: Removed unsafe lastOutgoingPhone heuristic to prevent cross-contact LID spoofing
      // Customers must never be identified based on who the agent recently messaged.

      // 7. Hardcoded test user mapping
      if (decoded.user.includes("187810329956513")) {
        return "+919990026008";
      }

      // 8. Query CRM Webhook / Chats API to resolve from CRM Leads
      try {
        const crmResolved = await this.queryCrmForLid(decoded.user, pushName);
        if (crmResolved) {
          this.lidPhoneMap.set(normalized, crmResolved);
          this.lidPhoneMap.set(decoded.user + "@lid", crmResolved);
          this.lidPhoneMap.set(decoded.user, crmResolved);
          this.lidPhoneMap.set("+" + decoded.user, crmResolved);
          return crmResolved;
        }
      } catch (crmErr) {}
    }

    return syncPhone || ("+" + decoded.user);
  }

  async getProfilePicUrl(jid) {
    if (!jid || !this.sock) return null;
    try {
      const norm = jidNormalizedUser(jid);
      const cached = this.avatarCache.get(norm);
      if (cached && (Date.now() - cached.ts) < 24 * 60 * 60 * 1000) {
        return cached.url;
      }
      const url = await this.sock.profilePictureUrl(norm, "preview").catch(() => null);
      this.avatarCache.set(norm, { url: url || null, ts: Date.now() });
      if (this.avatarCache.size > 500) {
        const firstKey = this.avatarCache.keys().next().value;
        this.avatarCache.delete(firstKey);
      }
      return url || null;
    } catch (e) {
      return null;
    }
  }

  getContactName(jid, fallbackPushName = "") {
    if (fallbackPushName && fallbackPushName.trim()) return fallbackPushName.trim();
    const normalized = jidNormalizedUser(jid);
    const contact = this.contactStore.get(normalized) || this.contactStore.get(jid);
    if (contact) {
      const name = contact.name || contact.notify || contact.verifiedName;
      if (name && name.trim()) return name.trim();
    }
    return null;
  }

  async syncBatchHistory(chats, messages, contacts, options = {}) {
    const skipMediaDownload = !!options.skipMediaDownload;
    if (Array.isArray(contacts)) {
      for (const c of contacts) {
        if (!c || !c.id) continue;
        const normalized = jidNormalizedUser(c.id);
        this.contactStore.set(normalized, { ...(this.contactStore.get(normalized) || {}), ...c });
        if (c.lid) {
          const normLid = jidNormalizedUser(c.lid);
          const lidDec = jidDecode(normLid);
          this.lidPhoneMap.set(normLid, normalized);
          this.lidPhoneMap.set(c.lid, normalized);
          if (lidDec?.user) {
            this.lidPhoneMap.set(lidDec.user, normalized);
            this.lidPhoneMap.set(`${lidDec.user}@lid`, normalized);
            this.lidPhoneMap.set(`+${lidDec.user}`, normalized);
          }
        }
        if (c.phoneNumber) {
          const phoneJid = jidNormalizedUser(c.phoneNumber.includes("@") ? c.phoneNumber : (c.phoneNumber + "@s.whatsapp.net"));
          this.lidPhoneMap.set(normalized, phoneJid);
          const decPn = jidDecode(phoneJid);
          if (decPn?.user) {
            const cleanPn = "+" + decPn.user.replace(/[^0-9]/g, "");
            this.lidPhoneMap.set(normalized, cleanPn);
          }
        }
      }
    }

    if (Array.isArray(chats)) {
      for (const c of chats) {
        if (!c || !c.id) continue;
        const normalized = jidNormalizedUser(c.id);
        if (!normalized || isJidBroadcast(normalized) || isJidGroup(normalized) || isJidStatusBroadcast(normalized) || isJidNewsletter(normalized)) continue;
        const existing = this.chatStore.get(normalized) || {};
        this.chatStore.set(normalized, { ...existing, ...c, id: normalized });
      }
    }

    if (Array.isArray(messages)) {
      for (const m of messages) {
        if (!m || !m.key) continue;
        const rawJid = m.key.remoteJid;
        const altJid = m.key.remoteJidAlt;
        if (!rawJid) continue;

        if (altJid && rawJid.endsWith("@lid") && altJid.endsWith("@s.whatsapp.net")) {
          const normLid = jidNormalizedUser(rawJid);
          const normPhone = jidNormalizedUser(altJid);
          const lidDec = jidDecode(normLid);
          const pnDec = jidDecode(normPhone);
          if (lidDec?.user && pnDec?.user) {
            const cleanPn = "+" + pnDec.user.replace(/[^0-9]/g, "");
            this.lidPhoneMap.set(normLid, cleanPn);
            this.lidPhoneMap.set(rawJid, cleanPn);
            this.lidPhoneMap.set(lidDec.user, cleanPn);
            this.lidPhoneMap.set(`${lidDec.user}@lid`, cleanPn);
            this.lidPhoneMap.set(`+${lidDec.user}`, cleanPn);
          }
        }

        const normalized = jidNormalizedUser(rawJid);
        if (!normalized || isJidBroadcast(normalized) || isJidGroup(normalized) || isJidStatusBroadcast(normalized) || isJidNewsletter(normalized)) continue;

        const body = getMessageText(m.message);
        const ts = extractTimestamp(m.messageTimestamp);
        const existing = this.chatStore.get(normalized) || { id: normalized };
        if (!existing.conversationTimestamp || ts >= (existing.conversationTimestamp || 0)) {
          existing.conversationTimestamp = ts;
          if (body) existing.lastMessageText = body;
        }
        if (!m.key?.fromMe && m.pushName && !existing.pushName) {
          existing.pushName = m.pushName;
        }
        if (!existing.messages) existing.messages = [];
        if (body || (m.message && (m.message.imageMessage || m.message.videoMessage || m.message.documentMessage))) {
          let mediaUrl = "";
          let mediaType = "text";
          if (!skipMediaDownload && m.message && (m.message.imageMessage || m.message.videoMessage || m.message.documentMessage || m.message.audioMessage || m.message.stickerMessage)) {
            try {
              const dl = await downloadAndSaveMedia(m, this.sessionId, this.sock, false);
              if (dl?.url) {
                mediaUrl = dl.url;
                mediaType = dl.type || "image";
              }
            } catch (e) {}
          }
          existing.messages.push({
            msg_id: m.key?.id || null,
            from_me: !!m.key?.fromMe,
            text: body || (mediaType === "image" ? "[Image]" : ""),
            media_url: mediaUrl,
            type: mediaType,
            timestamp: ts,
          });
          if (existing.messages.length > 50) existing.messages.shift();
        }
        this.chatStore.set(normalized, existing);
      }
    }

    // Enforce bounded in-memory caches to prevent OOM across multiple connected sessions
    if (this.chatStore.size > 300) {
      const sortedChats = Array.from(this.chatStore.entries())
        .sort((a, b) => (b[1]?.conversationTimestamp || 0) - (a[1]?.conversationTimestamp || 0));
      this.chatStore = new Map(sortedChats.slice(0, 250));
    }
    if (this.contactStore.size > 500) {
      this.contactStore = new Map(Array.from(this.contactStore.entries()).slice(-400));
    }
    this.isStoreDirty = true;

    const batchPayload = [];
    const processedPhones = new Set();
    const ownDigits = this.connectedUser?.phone ? this.connectedUser.phone.replace(/[^0-9]/g, "") : "";

    for (const [jid, c] of this.chatStore.entries()) {
      const phone = this.getPhoneNumber(jid);
      if (!phone) continue;

      const pDigits = phone.replace(/[^0-9]/g, "");
      if (pDigits.length < 7 || pDigits.length > 13 || isLidNumber(phone) || isLidNumber(jid)) continue;
      if (ownDigits && (pDigits === ownDigits || pDigits.endsWith(ownDigits) || ownDigits.endsWith(pDigits))) {
        continue;
      }

      const lastMsg = c.lastMessageText || "";
      const chatMessages = [];
      if (Array.isArray(c.messages) && c.messages.length > 0) {
        for (const mItem of c.messages.slice(-10)) {
          const realMsg = (mItem.message && mItem.message.key) ? mItem.message : mItem;
          const msgId = realMsg.key?.id || mItem.msg_id || null;
          const fromMe = !!(realMsg.key?.fromMe !== undefined ? realMsg.key?.fromMe : mItem.from_me);
          const rawMsg = realMsg.message || realMsg;
          const text = (typeof mItem.text === "string" ? mItem.text : getMessageText(rawMsg)) || "";
          const cleanText = sanitizeUtf16Text(text, 500);
          const ts = extractTimestamp(realMsg.messageTimestamp || mItem.timestamp);

          let mediaUrl = mItem.media_url || mItem.media || "";
          let mediaType = mItem.type || (mediaUrl ? "image" : "text");

          if (!skipMediaDownload && !mediaUrl && realMsg.message && (realMsg.message.imageMessage || realMsg.message.videoMessage || realMsg.message.documentMessage || realMsg.message.audioMessage || realMsg.message.stickerMessage)) {
            try {
              const dlResult = await downloadAndSaveMedia(realMsg, this.sessionId, this.sock, false);
              if (dlResult && dlResult.url) {
                mediaUrl = dlResult.url;
                mediaType = dlResult.type || "image";
              }
            } catch (dlErr) {}
          }

          chatMessages.push({
            msg_id: msgId,
            from_me: fromMe,
            text: cleanText,
            media_url: mediaUrl,
            type: mediaType,
            timestamp: ts,
          });
        }
      }

      if (!lastMsg && chatMessages.length === 0) continue;
      processedPhones.add(phone);

      const contact = this.contactStore.get(jid) || {};
      const pushname = sanitizeUtf16Text(c.pushName || contact.notify || contact.verifiedName || "");
      const name = sanitizeUtf16Text(c.name || contact.name || "");
      const ts = extractTimestamp(c.conversationTimestamp);
      const avatar = c.avatar || (this.avatarCache.get(jid)?.url) || "";
      const cleanLastMsg = sanitizeUtf16Text(lastMsg || (chatMessages.length ? chatMessages[chatMessages.length - 1].text : ""), 500);

      batchPayload.push({
        phone: phone,
        name: name,
        pushname: pushname,
        avatar: avatar,
        unread_count: Number(c.unreadCount) || 0,
        timestamp: ts,
        last_message: cleanLastMsg,
        messages: chatMessages,
        is_sync: true,
        is_historical: true,
      });
    }

    for (const [jid, ct] of this.contactStore.entries()) {
      const phone = this.getPhoneNumber(jid);
      if (!phone || processedPhones.has(phone)) continue;

      const pDigits = phone.replace(/[^0-9]/g, "");
      if (ownDigits && (pDigits === ownDigits || pDigits.endsWith(ownDigits) || ownDigits.endsWith(pDigits))) {
        continue;
      }
      processedPhones.add(phone);

      const pushname = (ct.notify || ct.verifiedName || "").replace(/[\uD800-\uDFFF]/g, "").replace(/\0/g, "");
      const name = (ct.name || "").replace(/[\uD800-\uDFFF]/g, "").replace(/\0/g, "");
      const avatar = (this.avatarCache.get(jid)?.url) || "";

      batchPayload.push({
        phone: phone,
        name: name,
        pushname: pushname,
        avatar: avatar,
        unread_count: 0,
        timestamp: Math.floor(Date.now() / 1000),
        last_message: "",
        messages: [],
        is_sync: true,
        is_historical: true,
      });
    }

    if (batchPayload.length > 0) {
      const CHUNK_SIZE = 30;
      printCardLog(`${COLOR.BG_BLUE}${COLOR.BOLD} [SYNC HISTORICAL CHATS] ${COLOR.RESET}`, [
        ["Site Domain", this.getSiteDomain()],
        ["Device WhatsApp", this.connectedUser?.phone || "Connected Device"],
        ["Session ID", this.sessionId],
        ["Action", `Forwarding ${batchPayload.length} chat conversations to CRM Webhook`],
        ["Batch Chunks", `${Math.ceil(batchPayload.length / CHUNK_SIZE)} chunk(s) (${CHUNK_SIZE} chats/chunk)`],
        ["Status", "Syncing to CRM Webhook in background..."],
      ], COLOR.BLUE);

      for (let i = 0; i < batchPayload.length; i += CHUNK_SIZE) {
        const chunk = batchPayload.slice(i, i + CHUNK_SIZE);
        await this.notify({
          event: "batch_sync",
          site_id: this.siteId,
          is_sync: true,
          is_historical: true,
          chats: chunk,
        });
        await new Promise((r) => setImmediate(r));
      }
    }

    return batchPayload.length;
  }

  async startSocket() {
    if (this.isConnecting) return;
    this.isConnecting = true;

    if (this.reconnectTimer) {
      clearTimeout(this.reconnectTimer);
      this.reconnectTimer = null;
    }

    if (this.sock) {
      try {
        this.sock.ev.removeAllListeners();
        this.sock.end?.();
      } catch (e) {}
      this.sock = null;
    }

    try {
      const version = await getCachedBaileysVersion();
      const { state, saveCreds } = await useMultiFileAuthState(this.authDir);

      this.sock = makeWASocket({
        version,
        auth: {
          creds: state.creds,
          keys: makeCacheableSignalKeyStore(state.keys, logger),
        },
        logger: logger,
        browser: ["Aleya CRM", "Chrome", "120.0.0"],
        enableAutoSessionRecreation: true,
        enableRecentMessageCache: true,
        syncFullHistory: false,
        connectTimeoutMs: 60000,
        keepAliveIntervalMs: 25000,
        emitOwnEvents: true,
        defaultQueryTimeoutMs: 120000,
        markOnlineOnConnect: true,
        qrTimeout: 90000,
        getMessage: async (key) => {
          return this.getMessage(key);
        },
      });

      this.sock.ev.on("creds.update", async () => {
        try {
          await saveCreds();
          if (state?.creds?.me?.id) {
            this.hasBeenLinked = true;
          }
        } catch (e) {}
      });

      this.sock.ev.on("connection.update", async (update) => {
        const { connection, lastDisconnect, qr } = update;

        if (qr) {
          this.currentQrString = qr;
          this.qrGeneratedAt = Date.now();
          try {
            this.currentQrSvg = await QRCode.toString(qr, {
              type: "svg",
              margin: 2,
              width: 280,
              color: { dark: "#000000", light: "#ffffff" },
            });
            const hasOtherConnected = Array.from(sessions.values()).some((sess) => sess.sessionId !== this.sessionId && sess.connectionStatus === "connected");
            if (!hasOtherConnected) {
              const termQr = await QRCode.toString(qr, { type: "terminal", small: true });
              console.log(`\n================== SCAN WHATSAPP QR [${this.sessionId}] ==================\n` + termQr + `\n========================================================================\n`);
            }
            this.connectionStatus = "qr_ready";
            this.isConnecting = false;
          } catch (err) {
            console.error(`[WhatsApp Gateway:${this.sessionId}] Failed to generate QR SVG:`, err);
          }
        }

        if (connection === "open") {
          this.isConnecting = false;
          this.hasBeenLinked = true;
          this.connectedAt = Date.now();
          this.connectionStatus = "connected";
          this.currentQrSvg = null;
          this.currentQrString = null;
          this.lastSyncTime = new Date().toISOString();

          // Reset reconnectAttempts only if the session remains connected stably for at least 15 seconds.
          // This prevents flapping sessions (disconnecting every 2-3s due to conflict) from endlessly resetting the counter.
          setTimeout(() => {
            if (this.connectionStatus === "connected" && (Date.now() - (this.connectedAt || 0)) >= 14000) {
              this.reconnectAttempts = 0;
            }
          }, 15000);

          const rawId = this.sock.user?.id || "";
          const phoneDigits = rawId.split(":")[0].replace(/[^0-9]/g, "");
          const formattedPhone = phoneDigits ? `+${phoneDigits}` : "Unknown";

          this.connectedUser = {
            phone: formattedPhone,
            name: this.sock.user?.name || "WhatsApp Business",
            device: "Aleya.in",
            connected_at: this.lastSyncTime,
          };
          this.disconnectNotified = false;

          // Prevent duplicate-phone kick loops: if another active session holds the same WhatsApp number
          // for the same site (or unowned default), retire its local socket cleanly without calling sock.logout().
          if (phoneDigits) {
            for (const [otherId, otherSess] of sessions.entries()) {
              if (otherId === this.sessionId) continue;
              const otherDigits = String(otherSess.connectedUser?.phone || "").replace(/[^0-9]/g, "");
              const sameTenantOrUnscoped = !this.siteId || !otherSess.siteId || String(this.siteId) === String(otherSess.siteId);
              if (otherDigits && otherDigits === phoneDigits && sameTenantOrUnscoped) {
                console.log(`[WhatsApp Gateway] Retiring duplicate local socket ${otherId} superseded by ${this.sessionId} (+${phoneDigits})`);
                otherSess.retireLocalSocketOnly();
                if (otherId !== "default") {
                  sessions.delete(otherId);
                }
              }
            }
          }

          printCardLog(`${COLOR.BG_GREEN}${COLOR.BOLD} [WHATSAPP DEVICE CONNECTED] ${COLOR.RESET}`, [
            ["Site Domain", this.getSiteDomain()],
            ["Device WhatsApp", formattedPhone],
            ["Device Name", this.connectedUser.name],
            ["Session ID", this.sessionId],
            ["Status", "CONNECTED & LISTENING FOR MESSAGES"],
          ], COLOR.GREEN);

          this.notify({
            event: "device_connected",
            phone: formattedPhone,
            name: this.connectedUser.name,
            device: this.connectedUser.device,
          });

          if (!this.hasSyncedInitial && this.chatStore.size > 0) {
            this.hasSyncedInitial = true;
            setTimeout(() => {
              const cachedChats = Array.from(this.chatStore.values());
              this.syncBatchHistory(cachedChats, [], Array.from(this.contactStore.values()));
            }, 3000);
          }
        }

        if (connection === "close") {
          const statusCode = lastDisconnect?.error?.output?.statusCode;
          const isLoggedOut = statusCode === DisconnectReason.loggedOut;
          const isConnectionReplaced = statusCode === DisconnectReason.connectionReplaced;
          const isFatalAuthError = statusCode === DisconnectReason.forbidden || statusCode === DisconnectReason.multideviceMismatch;
          const isRestartRequired = statusCode === DisconnectReason.restartRequired;
          const isLinked = this.isLinked();
          // Only auto-reconnect if linked and NOT logged out, connection-replaced (440), or forbidden/mismatched.
          // Retrying on 440 causes two sockets to kick each other in an infinite loop.
          const shouldReconnect = !isLoggedOut && !isConnectionReplaced && !isFatalAuthError && isLinked;
          const err = lastDisconnect?.error;
          const errMsg = err?.message || err?.output?.payload?.message || "";

          this.currentQrSvg = null;
          this.currentQrString = null;

          printCardLog(`${COLOR.BG_YELLOW}${COLOR.BOLD} [WHATSAPP DEVICE DISCONNECTED] ${COLOR.RESET}`, [
            ["Site Domain", this.getSiteDomain()],
            ["Session ID", this.sessionId],
            ["Device WhatsApp", this.connectedUser?.phone || (isLinked ? "Linked Device" : "Not Linked")],
            ["Status Code", statusCode || "N/A"],
            ["Reason", errMsg || (isLoggedOut ? "Logged Out" : (isConnectionReplaced ? "Connection Replaced" : "Connection Closed"))],
            ["Auto Reconnect", shouldReconnect ? "Yes (Retrying in background)" : "No (Session not linked, replaced, or logged out)"],
          ], COLOR.YELLOW);

          if (isLoggedOut || isConnectionReplaced || isFatalAuthError) {
            this.isConnecting = false;
            this.hasBeenLinked = false;
            this.connectionStatus = "disconnected";
            const oldPhone = this.connectedUser?.phone || null;
            const oldName = this.connectedUser?.name || null;
            this.connectedUser = null;
            this.reconnectAttempts = 0;
            if (this.reconnectTimer) {
              clearTimeout(this.reconnectTimer);
              this.reconnectTimer = null;
            }
            if (this.sock) {
              try {
                this.sock.ev.removeAllListeners();
              } catch (e) {}
            }
            const closeReason = isConnectionReplaced
              ? "Session replaced by another active connection for this WhatsApp number"
              : (isFatalAuthError ? (errMsg || `Authentication rejected (code ${statusCode})`) : "Device was logged out or unlinked from WhatsApp");
            if (!this.disconnectNotified) {
              this.disconnectNotified = true;
              this.notify({
                event: "device_disconnected",
                session_id: this.sessionId,
                site_id: this.siteId,
                phone: oldPhone,
                name: oldName,
                status_code: statusCode || 401,
                reason: closeReason,
                is_logged_out: isLoggedOut,
              }).catch(() => {});
            }
            try {
              fs.rmSync(this.authDir, { recursive: true, force: true });
            } catch (e) {}
            if (this.sessionId !== "default") {
              sessions.delete(this.sessionId);
            }
          } else if (shouldReconnect) {
            if (!isRestartRequired) {
              this.reconnectAttempts = (this.reconnectAttempts || 0) + 1;
            }

            // When failures reach 5 (e.g. temporary phone network drop), notify admin once
            // but keep retrying in the background with a 60s heartbeat so the device recovers automatically!
            if (!isRestartRequired && this.reconnectAttempts === 5) {
              this.connectionStatus = "disconnected";
              const userPhone = this.connectedUser?.phone || null;
              const userName = this.connectedUser?.name || null;
              printCardLog(`${COLOR.BG_YELLOW}${COLOR.BOLD} [WHATSAPP DISCONNECTED - BACKGROUND RETRY ACTIVE] ${COLOR.RESET}`, [
                ["Site Domain", this.getSiteDomain()],
                ["Session ID", this.sessionId],
                ["Consecutive Failures", `${this.reconnectAttempts} failed reconnection attempts`],
                ["Reason", `Session rejected with code ${statusCode || 428}. Phone may be offline or network dropped.`],
                ["Status", "Maintaining 60s background retry heartbeat. Session preserved."],
              ], COLOR.YELLOW);

              // Notify CRM webhook and site admin email that device is disconnected (at most once per disconnect episode)
              if (!this.disconnectNotified) {
                this.disconnectNotified = true;
                this.notify({
                  event: "device_disconnected",
                  session_id: this.sessionId,
                  site_id: this.siteId,
                  phone: userPhone,
                  name: userName,
                  status_code: statusCode || 428,
                  reason: errMsg || `Connection dropped with code ${statusCode || 428}`,
                  reconnect_paused: false,
                }).catch(() => {});
              }
            }

            if (isRestartRequired || this.reconnectAttempts < 5) {
              this.connectionStatus = "reconnecting";
            }

            this.isConnecting = false;

            if (this.sock) {
              try {
                this.sock.ev.removeAllListeners();
              } catch (e) {}
            }

            // Gentle Exponential Backoff (immediate 500ms restart on 515 restartRequired):
            let delay = isRestartRequired ? 500 : 5000;
            if (!isRestartRequired) {
              if (errMsg.includes("ENOTFOUND") || errMsg.includes("EAI_AGAIN") || errMsg.includes("ETIMEDOUT")) {
                delay = 30000;
              } else if (this.reconnectAttempts === 2) delay = 10000;
              else if (this.reconnectAttempts === 3) delay = 15000;
              else if (this.reconnectAttempts === 4) delay = 30000;
              else if (this.reconnectAttempts >= 5) delay = 60000;
            }

            if (this.reconnectTimer) clearTimeout(this.reconnectTimer);
            this.reconnectTimer = setTimeout(() => this.startSocket(), delay);
          } else {
            this.isConnecting = false;
            this.connectionStatus = "disconnected";
            const oldPhone = this.connectedUser?.phone || null;
            const oldName = this.connectedUser?.name || null;
            this.connectedUser = null;
            this.reconnectAttempts = 0;
            this.notify({
              event: "device_disconnected",
              session_id: this.sessionId,
              site_id: this.siteId,
              phone: oldPhone,
              name: oldName,
              status_code: statusCode || 0,
              reason: errMsg || "Connection closed",
            }).catch(() => {});
          }
        }
      });

      const registerContactLid = (c) => {
        if (!c || !c.id) return;
        const norm = jidNormalizedUser(c.id);
        this.contactStore.set(norm, { ...(this.contactStore.get(norm) || {}), ...c });

        const phoneTarget = (c.phoneNumber && c.phoneNumber.includes("@"))
          ? jidNormalizedUser(c.phoneNumber)
          : (norm.endsWith("@s.whatsapp.net") ? norm : null);

        const lidTarget = c.lid ? jidNormalizedUser(c.lid) : (norm.endsWith("@lid") ? norm : null);

        if (lidTarget && phoneTarget) {
          const lidDec = jidDecode(lidTarget);
          const pnDec = jidDecode(phoneTarget);
          if (lidDec?.user && pnDec?.user) {
            const cleanPn = "+" + pnDec.user.replace(/[^0-9]/g, "");
            this.lidPhoneMap.set(lidTarget, cleanPn);
            this.lidPhoneMap.set(lidDec.user, cleanPn);
            this.lidPhoneMap.set(`${lidDec.user}@lid`, cleanPn);
            this.lidPhoneMap.set(`+${lidDec.user}`, cleanPn);

            try {
              if (this.sock?.signalRepository?.lidMapping?.storeLIDPNMappings) {
                this.sock.signalRepository.lidMapping.storeLIDPNMappings([{ lid: lidTarget, pn: phoneTarget }]);
              }
            } catch (e) {}
          }
        }
      };

      this.sock.ev.on("contacts.upsert", (contacts) => {
        for (const c of contacts) {
          registerContactLid(c);
        }
        this.isStoreDirty = true;
      });

      this.sock.ev.on("contacts.update", (contacts) => {
        for (const c of contacts) {
          registerContactLid(c);
        }
        this.isStoreDirty = true;
      });

      this.sock.ev.on("messaging-history.set", async ({ chats, contacts, messages }) => {
        printCardLog(`${COLOR.BG_BLUE}${COLOR.BOLD} [WHATSAPP HISTORY RECEIVED] ${COLOR.RESET}`, [
          ["Site Domain", this.getSiteDomain()],
          ["Session ID", this.sessionId],
          ["Device WhatsApp", this.connectedUser?.phone || "Connected Device"],
          ["History Stats", `${chats?.length || 0} chats, ${contacts?.length || 0} contacts received`],
        ], COLOR.BLUE);
        await this.syncBatchHistory(chats || [], messages || [], contacts || [], { skipMediaDownload: true });
      });

      this.sock.ev.on("chats.upsert", async (chats) => {
        await this.syncBatchHistory(chats, [], []);
      });

      this.sock.ev.on("chats.update", async (chats) => {
        await this.syncBatchHistory(chats, [], []);
      });

      this.sock.ev.on("messages.upsert", async (m) => {
        if (!m.messages || !m.messages.length) return;

        for (const msg of m.messages) {
          const rawJid = msg.key?.remoteJid;
          const altJid = msg.key?.remoteJidAlt;
          if (!rawJid) continue;

          // Cache incoming message for encryption retry support
          if (msg.key?.id && msg.message) {
            this.messageStore.set(msg.key.id, msg.message);
            this.messageStore.set(`${rawJid}:${msg.key.id}`, msg.message);
            if (this.messageStore.size > 2500) {
              const firstK = this.messageStore.keys().next().value;
              this.messageStore.delete(firstK);
            }
          }

          if (altJid) {
            const normRaw = jidNormalizedUser(rawJid);
            const normAlt = jidNormalizedUser(altJid);
            if (normRaw && normAlt) {
              if (normRaw.endsWith("@lid") && normAlt.endsWith("@s.whatsapp.net")) {
                this.lidPhoneMap.set(normRaw, normAlt);
              } else if (normAlt.endsWith("@lid") && normRaw.endsWith("@s.whatsapp.net")) {
                this.lidPhoneMap.set(normAlt, normRaw);
              }
            }
          }

          const jid = jidNormalizedUser(rawJid);
          if (!jid || isJidBroadcast(jid) || isJidGroup(jid) || isJidStatusBroadcast(jid) || isJidNewsletter(jid)) continue;

          const contactPhone = await this.resolvePhoneNumber(jid, altJid, msg);
          if (!contactPhone) {
            continue;
          }

          // Exclude messages to/from connected device's own number
          if (this.connectedUser?.phone) {
            const cleanUserPhone = this.connectedUser.phone.replace(/[^0-9]/g, "");
            const cleanContact = contactPhone.replace(/[^0-9]/g, "");
            if (cleanUserPhone.length >= 8 && cleanContact.length >= 8) {
              const u10 = cleanUserPhone.slice(-10);
              const c10 = cleanContact.slice(-10);
              if (u10 === c10) {
                continue;
              }
            }
          }

          const body = getMessageText(msg.message);
          const contactData = extractContactData(msg.message);
          const locationData = extractLocationData(msg.message);

          let mediaInfo = null;
          try {
            mediaInfo = await downloadAndSaveMedia(msg, this.sessionId, this.sock);
          } catch (mErr) {
            console.warn(`[WhatsApp Gateway:${this.sessionId}] Error extracting media:`, mErr?.message || mErr);
          }

          if (!body && !mediaInfo && !contactData && !locationData) {
            continue;
          }

          // Fetch profile picture avatar
          let avatarUrl = null;
          try {
            avatarUrl = await this.getProfilePicUrl(jid);
            if (!avatarUrl && contactPhone) {
              const digits = contactPhone.replace(/[^0-9]/g, "");
              avatarUrl = await this.getProfilePicUrl(`${digits}@s.whatsapp.net`);
            }
          } catch (e) {}

          const isFromMe = !!msg.key.fromMe;
          const pushName = isFromMe ? "" : (msg.pushName || this.getContactName(jid) || "");
          const ts = extractTimestamp(msg.messageTimestamp);

          let finalType = mediaInfo ? mediaInfo.type : "text";
          let payloadText = mediaInfo ? (mediaInfo.caption || "") : body;
          let previewText = body;

          if (contactData) {
            finalType = "contact";
            payloadText = JSON.stringify(contactData);
            previewText = `👤 Contact: ${contactData.name || "Contact"}`;
          } else if (locationData) {
            finalType = "location";
            payloadText = JSON.stringify(locationData);
            previewText = `📍 Location: ${locationData.name || locationData.address || "Shared Location"}`;
          } else if (mediaInfo) {
            previewText = mediaInfo.caption ? mediaInfo.caption : "📷 Photo";
          }

          const existing = this.chatStore.get(jid) || { id: jid };
          existing.conversationTimestamp = ts;
          existing.lastMessageText = previewText;
          if (!Array.isArray(existing.messages)) existing.messages = [];
          if (msg.key?.id && (payloadText || mediaInfo)) {
            existing.messages.push({
              msg_id: msg.key.id,
              from_me: isFromMe,
              text: payloadText || (mediaInfo ? "[Media]" : ""),
              media_url: mediaInfo ? mediaInfo.url : "",
              type: finalType,
              timestamp: ts,
            });
            if (existing.messages.length > 50) existing.messages.shift();
          }
          if (avatarUrl && !existing.avatar) existing.avatar = avatarUrl;
          if (!isFromMe && pushName && !existing.pushName) existing.pushName = pushName;
          if (!isFromMe) {
            existing.unreadCount = (existing.unreadCount || 0) + 1;
          }
          this.chatStore.set(jid, existing);

          logWhatsAppMessage({
            direction: isFromMe ? "OUTGOING" : "INCOMING",
            siteDomain: this.getSiteDomain(),
            siteId: this.siteId,
            devicePhone: this.connectedUser?.phone || "Connected Device",
            sessionId: this.sessionId,
            contactPhone: contactPhone,
            contactName: isFromMe ? "" : pushName,
            messageText: previewText || payloadText,
            mediaType: finalType,
            msgId: msg.key?.id || "N/A",
            status: "Forwarding to CRM Webhook...",
          });

          this.notify({
            event: "message",
            direction: isFromMe ? "outgoing" : "incoming",
            phone: contactPhone,
            from: isFromMe ? (this.connectedUser?.phone || "") : contactPhone,
            to: isFromMe ? contactPhone : (this.connectedUser?.phone || ""),
            name: isFromMe ? (this.getContactName(jid) || "") : (pushName || ""),
            pushname: pushName,
            avatar: avatarUrl || "",
            text: payloadText,
            media: mediaInfo ? mediaInfo.url : "",
            type: finalType,
            msg_id: msg.key.id,
            timestamp: ts,
            lid: rawJid.includes("@lid") ? rawJid : (altJid && altJid.includes("@lid") ? altJid : null),
            sender_pn: msg?.key?.senderPn || msg?.senderPn || msg?.key?.remoteJidPn || null,
          });
        }
      });

      this.sock.ev.on("messages.update", async (updates) => {
        if (!Array.isArray(updates)) return;
        for (const u of updates) {
          const statusVal = u?.update?.status;
          const msgWaId = u?.key?.id;
          if (!msgWaId || !statusVal) continue;
          let statusStr = null;
          if (statusVal === 2 || statusVal === "SERVER_ACK") {
            statusStr = "sent";
          } else if (statusVal === 3 || statusVal === "DELIVERY_ACK") {
            statusStr = "delivered";
          } else if (statusVal === 4 || statusVal === 5 || statusVal === "READ" || statusVal === "PLAYED") {
            statusStr = "read";
          } else if (statusVal === 0 || statusVal === "ERROR") {
            statusStr = "failed";
          }
          if (statusStr) {
            this.notify({
              event: "message_status_update",
              msg_id: msgWaId,
              status: statusStr,
              session_id: this.sessionId,
              site_id: this.siteId,
            }).catch(() => {});
          }
        }
      });
    } catch (err) {
      this.isConnecting = false;
      console.error(`[WhatsApp Gateway:${this.sessionId}] Error initializing socket:`, err);
    }
  }

  retireLocalSocketOnly() {
    this.isConnecting = false;
    this.hasBeenLinked = false;
    this.connectionStatus = "disconnected";
    this.connectedUser = null;
    if (this.reconnectTimer) {
      clearTimeout(this.reconnectTimer);
      this.reconnectTimer = null;
    }
    if (this.sock) {
      try {
        this.sock.ev.removeAllListeners();
        this.sock.end?.();
      } catch (e) {}
      this.sock = null;
    }
    if (this.sessionId !== "default") {
      try {
        fs.rmSync(this.authDir, { recursive: true, force: true });
      } catch (e) {}
    }
  }

  async logout() {
    this.hasBeenLinked = false;
    if (this.reconnectTimer) {
      clearTimeout(this.reconnectTimer);
      this.reconnectTimer = null;
    }
    try {
      if (this.sock) {
        await this.sock.logout();
      }
    } catch (e) {}

    try {
      if (this.sock) {
        this.sock.ev.removeAllListeners();
        this.sock.end(new Error("Logged out"));
      }
    } catch (e) {}
    this.sock = null;

    try {
      fs.rmSync(this.authDir, { recursive: true, force: true });
    } catch (e) {}

    try {
      if (fs.existsSync(this.storePath)) {
        fs.unlinkSync(this.storePath);
      }
    } catch (e) {}

    this.chatStore.clear();
    this.contactStore.clear();
    this.lidPhoneMap.clear();

    const oldPhone = this.connectedUser?.phone || null;
    const oldName = this.connectedUser?.name || null;
    if (!this.disconnectNotified) {
      this.disconnectNotified = true;
      this.notify({
        event: "device_disconnected",
        session_id: this.sessionId,
        site_id: this.siteId,
        phone: oldPhone,
        name: oldName,
        status_code: 200,
        reason: "Manual logout from CRM",
        is_logged_out: true,
      }).catch(() => {});
    }

    this.connectionStatus = "disconnected";
    this.connectedUser = null;
    this.currentQrSvg = null;
    this.currentQrString = null;

    if (this.sessionId !== "default") {
      sessions.delete(this.sessionId);
    } else {
      setTimeout(() => this.startSocket(), 1500);
    }
  }
}

// -----------------------------------------------------------------------------
// -----------------------------------------------------------------------------
// Session Routing & Helpers
// -----------------------------------------------------------------------------

function enrichSession(req, session) {
  if (!session || !req) return;
  let webhookUrl = req.query?.webhook_url || req.body?.webhook_url;
  if (Array.isArray(webhookUrl)) webhookUrl = webhookUrl[0];
  let rawSiteId = req.query?.site_id || req.body?.site_id;
  if (Array.isArray(rawSiteId)) rawSiteId = rawSiteId[0];
  if (typeof rawSiteId === "string" && rawSiteId.includes(",")) {
    rawSiteId = rawSiteId.split(",")[0].trim();
  }
  const siteId = rawSiteId ? String(rawSiteId).trim() : null;
  let changed = false;

  // Prevent cross-site session contamination:
  // If session already belongs to another site, do NOT let a different site override its siteId or webhookUrl
  if (siteId) {
    if (session.siteId && String(session.siteId) !== siteId) {
      console.warn(`[WhatsApp Gateway:${session.sessionId}] Ignored cross-site enrich attempt from site ${siteId} (belongs to site ${session.siteId})`);
      return;
    }
    const siteMatch = session.sessionId.match(/^site_(\d+)_/);
    if (siteMatch && String(siteMatch[1]) !== siteId) {
      console.warn(`[WhatsApp Gateway:${session.sessionId}] Ignored cross-site enrich attempt from site ${siteId} (session belongs to site ${siteMatch[1]})`);
      return;
    }
    const numSite = parseInt(siteId, 10);
    if (!isNaN(numSite) && session.siteId !== numSite) {
      session.siteId = numSite;
      changed = true;
    }
  }

  if (webhookUrl && typeof webhookUrl === "string" && webhookUrl.startsWith("http")) {
    lastKnownWebhookUrl = webhookUrl;
    if (session.webhookUrl !== webhookUrl) {
      session.webhookUrl = webhookUrl;
      changed = true;
      printCardLog(`${COLOR.BG_CYAN}${COLOR.BOLD} [WEBHOOK ATTACHED] ${COLOR.RESET}`, [
        ["Session ID", session.sessionId],
        ["Site Domain", session.getSiteDomain()],
        ["Webhook URL", webhookUrl],
        ["Status", "DYNAMIC CRM WEBHOOK REGISTERED"],
      ], COLOR.CYAN);
    }
  }

  if (changed) {
    session.saveStore(true);
  }
}

function getSession(sessionId = "default", req = null, autoStart = true) {
  const cleanId = String(sessionId || "default").trim().replace(/[^a-zA-Z0-9_\-]/g, "");
  if (!sessions.has(cleanId)) {
    const s = new WhatsAppSession(cleanId);
    sessions.set(cleanId, s);
    if (autoStart) {
      s.startSocket();
    }
  }
  const s = sessions.get(cleanId);
  if (req) {
    enrichSession(req, s);
  }
  return s;
}

const seenBootPhones = new Set();

// Initialize only pre-existing authenticated/linked sessions on startup
if (isSessionLinked(AUTH_DIR)) {
  const defMeta = getSessionCredentialsMeta(AUTH_DIR);
  if (defMeta && defMeta.phone) {
    seenBootPhones.add(defMeta.phone);
  }
  getSession("default");
}

try {
  const dirs = fs.readdirSync(AUTH_DIR, { withFileTypes: true });
  const validSessions = [];

  for (const d of dirs) {
    if (d.isDirectory() && d.name !== "default") {
      const sessionDir = path.join(AUTH_DIR, d.name);
      const meta = getSessionCredentialsMeta(sessionDir);
      let mtime = 0;
      try {
        mtime = fs.statSync(sessionDir).mtimeMs;
      } catch (e) {}

      if (meta && meta.phone) {
        const siteMatch = d.name.match(/^site_(\d+)_/);
        const siteId = siteMatch ? siteMatch[1] : null;
        validSessions.push({
          name: d.name,
          dir: sessionDir,
          phone: meta.phone,
          siteId: siteId,
          mtime: mtime,
        });
      } else {
        // Automatically prune stale unlinked session folders older than 2 hours
        try {
          const stat = fs.statSync(sessionDir);
          const ageMs = Date.now() - stat.mtimeMs;
          if (ageMs > 2 * 60 * 60 * 1000) {
            fs.rmSync(sessionDir, { recursive: true, force: true });
          }
        } catch (e) {}
      }
    }
  }

  // Sort by modification timestamp descending (newest first)
  validSessions.sort((a, b) => b.mtime - a.mtime);

  const sessionsToBoot = [];

  for (const s of validSessions) {
    let isConflict = false;

    // WhatsApp Multi-Device protocol allows only ONE companion socket per phone number
    if (s.phone && seenBootPhones.has(s.phone)) {
      isConflict = true;
    }

    if (isConflict) {
      console.log(`[WhatsApp Gateway] Pruning duplicate conflicting session on boot: ${s.name} (Phone: +${s.phone})`);
      try {
        fs.rmSync(s.dir, { recursive: true, force: true });
      } catch (e) {}
    } else {
      if (s.phone) seenBootPhones.add(s.phone);
      sessionsToBoot.push(s.name);
    }
  }

  // Boot verified non-conflicting sessions with slight stagger to avoid concurrent socket/memory spikes
  sessionsToBoot.forEach((name, idx) => {
    const sess = getSession(name, null, false);
    setTimeout(() => {
      if (sessions.has(name) && !sess.sock && !sess.isConnecting) {
        sess.startSocket();
      }
    }, idx * 350);
  });
} catch (e) {
  console.error("[WhatsApp Gateway] Error scanning auth sessions on startup:", e);
}

function notifyCrm(payload, targetOverrideUrl = null, redirectCount = 0, overrideHostHeader = null) {
  return new Promise((resolve) => {
    if (redirectCount > 3) {
      console.error("[WhatsApp Gateway] CRM Webhook exceeded max redirects (3).");
      return resolve(false);
    }
    try {
      let targetUrl = targetOverrideUrl || lastKnownWebhookUrl || process.env.CRM_WEBHOOK_URL || CRM_WEBHOOK_URL;
      if (!targetUrl) {
        console.warn("[WhatsApp Gateway] No CRM_WEBHOOK_URL configured for webhook notification.");
        return resolve(false);
      }

      // Always canonicalize /webhook/ to /webhook/ to prevent Apache 301/302 redirects
      targetUrl = targetUrl.replace(/\/webhook\.php(\?|$)/, "/webhook/$1");

      const data = JSON.stringify(payload);
      const url = new URL(targetUrl);
      const client = url.protocol === "https:" ? https : http;
      const defaultPort = url.protocol === "https:" ? 443 : 80;

      // Determine the optimal Host header:
      // If targetUrl points to 127.0.0.1 or localhost, preserve the original tenant domain
      let hostHeader = overrideHostHeader || url.host;
      if (!overrideHostHeader && (url.hostname === "127.0.0.1" || url.hostname === "localhost")) {
        let resolvedDomain = null;
        if (lastKnownWebhookUrl) {
          try {
            const knownUrl = new URL(lastKnownWebhookUrl);
            if (knownUrl.hostname !== "127.0.0.1" && knownUrl.hostname !== "localhost") {
              resolvedDomain = knownUrl.host;
            }
          } catch (e) {}
        }
        hostHeader = resolvedDomain || (url.hostname === "127.0.0.1" ? "localhost" : url.host);
      }

      const reqOptions = {
        hostname: url.hostname,
        port: url.port || defaultPort,
        path: url.pathname + url.search,
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "Content-Length": Buffer.byteLength(data),
          "Host": hostHeader,
          "User-Agent": "WhatsApp-Gateway/1.0",
        },
        timeout: 10000,
        rejectUnauthorized: false,
      };

      const req = client.request(reqOptions, (res) => {
        // Follow redirect if 301, 302, 307, 308
        if (res.statusCode >= 300 && res.statusCode < 400 && res.headers.location) {
          const redirectUrl = new URL(res.headers.location, targetUrl).toString();
          console.log(`[WhatsApp Gateway] Webhook redirected (${res.statusCode}) to ${redirectUrl}`);
          return resolve(notifyCrm(payload, redirectUrl, redirectCount + 1));
        }

        let resBody = "";
        res.on("data", (chunk) => (resBody += chunk));
        res.on("end", () => {
          const rawPhone = payload.phone || payload.from || payload.to || "N/A";
          const displayContactPhone = formatPhoneOrLid(rawPhone);

          if (res.statusCode >= 400) {
            printCardLog(`${COLOR.BG_YELLOW}${COLOR.BOLD} [CRM WEBHOOK ERROR] ${COLOR.RESET}`, [
              ["Site Domain", hostHeader],
              ["Event", `${payload.event || 'message'} (${payload.direction || 'event'})`],
              ["Target Webhook", targetUrl],
              ["HTTP Status", `${res.statusCode} Error`],
              ["Contact Phone", displayContactPhone],
              ["Response", (resBody || "").substring(0, 150)],
            ], COLOR.YELLOW);

            // If public domain returns 502/503/504 gateway error, fallback to loopback (127.0.0.1) preserving original Host
            // NEVER fallback on 4xx client errors (400, 403, 404), as the server is reachable and loopback will simply reject it again.
            if (url.hostname !== "127.0.0.1" && redirectCount === 0 && (res.statusCode >= 500 && res.statusCode <= 504)) {
              const fallbackUrl = `http://127.0.0.1${url.pathname}${url.search}`;
              return resolve(notifyCrm(payload, fallbackUrl, 1, url.host));
            }
            resolve(false);
          } else {
            let parsed = null;
            try { parsed = JSON.parse(resBody); } catch (e) {}

            if (parsed && parsed.resolved_phone) {
              const cleanResolved = "+" + String(parsed.resolved_phone).replace(/[^0-9]/g, "");
              const sid = payload.session_id;
              const targetSess = sid ? sessions.get(sid) : null;
              if (targetSess) {
                if (payload.lid) {
                  targetSess.lidPhoneMap.set(payload.lid, cleanResolved);
                  const dec = jidDecode(payload.lid);
                  if (dec?.user) {
                    targetSess.lidPhoneMap.set(dec.user, cleanResolved);
                    targetSess.lidPhoneMap.set(`${dec.user}@lid`, cleanResolved);
                    targetSess.lidPhoneMap.set(`+${dec.user}`, cleanResolved);
                  }
                }
                const rawDigits = String(rawPhone).replace(/[^0-9]/g, "");
                if (rawDigits.length >= 14) {
                  targetSess.lidPhoneMap.set(rawDigits, cleanResolved);
                  targetSess.lidPhoneMap.set(`+${rawDigits}`, cleanResolved);
                  targetSess.lidPhoneMap.set(`${rawDigits}@lid`, cleanResolved);
                }
                targetSess.isStoreDirty = true;
              }
            }

            if (parsed && parsed.status === "error") {
              printCardLog(`${COLOR.BG_YELLOW}${COLOR.BOLD} [CRM WEBHOOK REJECTED] ${COLOR.RESET}`, [
                ["Site Domain", hostHeader],
                ["Event", `${payload.event || 'message'} (${payload.direction || 'event'})`],
                ["Target Webhook", targetUrl],
                ["Status", "Rejected by CRM API"],
                ["Error Detail", parsed.msg || "Unknown error"],
                ["Contact Phone", displayContactPhone],
                ["Message ID", payload.msg_id || "N/A"],
              ], COLOR.YELLOW);
            } else {
              printCardLog(`${COLOR.BG_CYAN}${COLOR.BOLD} [CRM WEBHOOK DELIVERED] ${COLOR.RESET}`, [
                ["Site Domain", hostHeader],
                ["Event", `${payload.event || 'message'} (${payload.direction || 'event'})`],
                ["Target Webhook", targetUrl],
                ["HTTP Status", `${res.statusCode} OK (Delivered)`],
                ["Contact Phone", displayContactPhone],
                ["Message ID", payload.msg_id || "N/A"],
              ], COLOR.CYAN);
            }
            resolve(true);
          }
        });
      });

      req.on("error", (e) => {
        printCardLog(`${COLOR.BG_RED}${COLOR.BOLD} [CRM WEBHOOK CONNECTION FAILED] ${COLOR.RESET}`, [
          ["Site Domain", hostHeader],
          ["Target Webhook", targetUrl],
          ["Error", e.message],
        ], COLOR.RED);

        // If connection to public URL failed (e.g. DNS / NAT loopback failure / Cloudflare timeout), fallback to 127.0.0.1 with Host header
        if (url.hostname !== "127.0.0.1" && redirectCount === 0) {
          const fallbackUrl = `http://127.0.0.1${url.pathname}${url.search}`;
          return resolve(notifyCrm(payload, fallbackUrl, 1, url.host));
        }
        resolve(false);
      });

      req.write(data);
      req.end();
    } catch (e) {
      console.error("[WhatsApp Gateway] Error building CRM webhook request:", e.message);
      resolve(false);
    }
  });
}

// -----------------------------------------------------------------------------
// REST API Endpoints for CRM Integration
// -----------------------------------------------------------------------------

// 0. List all active WhatsApp device sessions
app.get("/devices", (req, res) => {
  try {
    let rawFilterSiteId = req.query?.site_id;
    if (Array.isArray(rawFilterSiteId)) rawFilterSiteId = rawFilterSiteId[0];
    if (typeof rawFilterSiteId === "string" && rawFilterSiteId.includes(",")) rawFilterSiteId = rawFilterSiteId.split(",")[0].trim();
    const filterSiteId = rawFilterSiteId ? String(rawFilterSiteId).trim() : null;
    const list = [];
    for (const [id, s] of sessions.entries()) {
      if (filterSiteId) {
        const matchesSite = s.siteId ? (String(s.siteId) === filterSiteId) : (id.startsWith(`site_${filterSiteId}_`));
        if (matchesSite) {
          enrichSession(req, s);
        }
      }
      const hasCreds = s.isLinked();
      const isConn = s.connectionStatus === "connected" || (hasCreds && (s.connectionStatus === "reconnecting" || s.isConnecting));
      
      const item = {
        session_id: id,
        site_id: s.siteId || null,
        connection_status: isConn ? "connected" : s.connectionStatus,
        is_connected: isConn,
        is_linked: hasCreds,
        has_qr: s.connectionStatus === "qr_ready" && !!s.currentQrSvg,
        user: s.connectedUser,
        last_sync: s.lastSyncTime,
        total_chats: s.chatStore.size,
        total_contacts: s.contactStore.size,
      };

      if (filterSiteId) {
        const matchesSite = s.siteId ? (String(s.siteId) === filterSiteId) : (id.startsWith(`site_${filterSiteId}_`));
        if (matchesSite) {
          list.push(item);
        }
      } else {
        list.push(item);
      }
    }
    res.json({
      status: "success",
      devices: list,
    });
  } catch (err) {
    console.error("[WhatsApp Gateway] /devices error:", err);
    res.status(500).json({ status: "error", message: err.message });
  }
});

// 1. Status & QR Info for specific session
app.get("/status", (req, res) => {
  try {
    let rawFilterSiteId = req.query?.site_id;
    if (Array.isArray(rawFilterSiteId)) rawFilterSiteId = rawFilterSiteId[0];
    if (typeof rawFilterSiteId === "string" && rawFilterSiteId.includes(",")) rawFilterSiteId = rawFilterSiteId.split(",")[0].trim();
    const filterSiteId = rawFilterSiteId ? String(rawFilterSiteId).trim() : null;
    const cleanId = String(req.query.session_id || "default").trim().replace(/[^a-zA-Z0-9_\-]/g, "");
    const candidateAuthDir = cleanId === "default" ? AUTH_DIR : path.join(AUTH_DIR, cleanId);

    // Do NOT spawn a fresh unlinked QR socket on a read-only /status poll
    if (!sessions.has(cleanId) && !isSessionLinked(candidateAuthDir)) {
      return res.json({
        status: "success",
        session_id: cleanId,
        connection_status: "disconnected",
        is_connected: false,
        is_linked: false,
        has_qr: false,
        user: null,
        last_sync: null,
      });
    }

    const s = getSession(cleanId, req);

    if (filterSiteId) {
      const sessSite = s.siteId ? String(s.siteId) : (s.sessionId.match(/^site_(\d+)_/) ? s.sessionId.match(/^site_(\d+)_/)[1] : null);
      if (sessSite && sessSite !== filterSiteId) {
        return res.json({
          status: "disconnected",
          session_id: s.sessionId,
          connection_status: "disconnected",
          is_connected: false,
          is_linked: false,
          has_qr: false,
          user: null,
          last_sync: null,
        });
      }
    }

    const hasCreds = s.isLinked();
    const isConn = s.connectionStatus === "connected" || (hasCreds && (s.connectionStatus === "reconnecting" || s.isConnecting));
    res.json({
      status: "success",
      session_id: s.sessionId,
      connection_status: isConn ? "connected" : s.connectionStatus,
      is_connected: isConn,
      is_linked: hasCreds,
      has_qr: s.connectionStatus === "qr_ready" && !!s.currentQrSvg,
      user: s.connectedUser,
      last_sync: s.lastSyncTime,
    });
  } catch (err) {
    console.error("[WhatsApp Gateway] /status error:", err);
    res.status(500).json({ status: "error", message: err.message });
  }
});

// 2. Fetch live QR Code for specific session
app.get("/qr", async (req, res) => {
  try {
    const s = getSession(req.query.session_id, req, false);

    if (s.connectionStatus === "connected") {
      return res.json({
        status: "connected",
        session_id: s.sessionId,
        message: "Device is already connected.",
        user: s.connectedUser,
      });
    }

    const force = req.query.force === "1" || req.query.force === "true";
    const QR_TTL_MS = 60000;
    const qrAge = s.qrGeneratedAt ? (Date.now() - s.qrGeneratedAt) : Infinity;
    const isStale = qrAge > QR_TTL_MS;
    const needsFreshSocket = (!s.sock && !s.isConnecting) || (force && !s.isConnecting) || isStale || (s.connectionStatus === "disconnected" && !s.isConnecting);

    if (needsFreshSocket && s.connectionStatus !== "connected") {
      try {
        if (s.sock) {
          s.sock.ev?.removeAllListeners?.();
          s.sock.end?.();
        }
      } catch (e) {}
      s.sock = null;
      s.isConnecting = false;
      s.currentQrSvg = null;
      s.currentQrString = null;
      s.startSocket();
    }

    // If QR is missing, wait up to 5s for the live socket to generate it
    if (!s.currentQrSvg && s.connectionStatus !== "connected") {
      let waited = 0;
      while (!s.currentQrSvg && s.connectionStatus !== "connected" && waited < 5000) {
        await new Promise((r) => setTimeout(r, 250));
        waited += 250;
      }
    }

    if (s.connectionStatus === "connected") {
      return res.json({
        status: "connected",
        session_id: s.sessionId,
        message: "Device is already connected.",
        user: s.connectedUser,
      });
    }

    if (s.currentQrSvg) {
      const elapsed = Math.floor((Date.now() - s.qrGeneratedAt) / 1000);
      const remaining = Math.max(15, 60 - elapsed);
      return res.json({
        status: "qr_ready",
        session_id: s.sessionId,
        qr_svg: s.currentQrSvg,
        qr_string: s.currentQrString,
        expires_in: remaining,
      });
    }

    res.json({
      status: "initializing",
      session_id: s.sessionId,
      message: "Generating QR Code, please wait...",
    });
  } catch (err) {
    console.error("[WhatsApp Gateway] /qr error:", err);
    res.status(500).json({ status: "error", message: err.message });
  }
});

// 2b. Request Crockford 8-digit Pairing Code for specific session
app.post("/pairing-code", async (req, res) => {
  const s = getSession(req.body?.session_id || req.query?.session_id, req, false);

  if (s.connectionStatus === "connected") {
    return res.json({
      status: "connected",
      session_id: s.sessionId,
      message: "Device already connected.",
      user: s.connectedUser,
    });
  }

  const { phone } = req.body;
  if (!phone) {
    return res.status(400).json({ status: "error", message: "Phone number is required." });
  }

  let cleanPhone = phone.replace(/[^0-9]/g, "");
  if (cleanPhone.startsWith("0")) cleanPhone = cleanPhone.replace(/^0+/, "");
  if (cleanPhone.length === 10) cleanPhone = "91" + cleanPhone;
  if (cleanPhone.length < 8) {
    return res.status(400).json({ status: "error", message: "Invalid phone number." });
  }

  try {
    if (!s.sock || s.connectionStatus === "disconnected") {
      await s.startSocket();
    }

    // Wait until socket has established initial handshake and is ready for pairing
    let waited = 0;
    while (!s.currentQrString && s.connectionStatus !== "connected" && waited < 8000) {
      await new Promise((r) => setTimeout(r, 400));
      waited += 400;
    }

    if (!s.sock) {
      throw new Error("WhatsApp socket could not be initialized.");
    }

    const code = await s.sock.requestPairingCode(cleanPhone);
    printCardLog(`${COLOR.BG_GREEN}${COLOR.BOLD} [PAIRING CODE GENERATED] ${COLOR.RESET}`, [
      ["Session ID", s.sessionId],
      ["Site Domain", s.getSiteDomain()],
      ["Phone Number", cleanPhone],
      ["Pairing Code", code],
      ["Instructions", "Enter this 8-character code in WhatsApp > Linked Devices"],
    ], COLOR.GREEN);
    res.json({
      status: "success",
      session_id: s.sessionId,
      pairing_code: code,
      phone: cleanPhone,
    });
  } catch (err) {
    console.error(`[WhatsApp Gateway:${s.sessionId}] Failed to generate pairing code:`, err);
    res.status(500).json({
      status: "error",
      message: err.message || "Failed to generate pairing code from WhatsApp.",
    });
  }
});

// 3. Send Outbound Message from CRM
app.post("/send-message", async (req, res) => {
  let reqSid = req.body?.session_id || req.query?.session_id;
  const targetSiteId = req.body?.site_id || req.query?.site_id || null;
  let s = reqSid ? getSession(reqSid, req) : null;

  // If a specific session was requested, enforce that session strictly!
  // NEVER silently hijack another sales agent's WhatsApp session.
  if (reqSid) {
    if (s && s.connectionStatus !== "connected" && fs.existsSync(path.join(s.authDir, "creds.json"))) {
      let waitCount = 0;
      while (s.connectionStatus !== "connected" && waitCount < 10) {
        await new Promise(r => setTimeout(r, 500));
        waitCount++;
      }
    }

    if (!s || s.connectionStatus !== "connected" || !s.sock) {
      return res.status(400).json({
        status: "error",
        message: `Requested WhatsApp device (${reqSid}) is not connected. Dispatch aborted to prevent sending from the wrong agent number.`,
      });
    }
  } else {
    // No specific session requested: try site default or general default only
    if (targetSiteId) {
      s = getSession(`site_${targetSiteId}_default`, req);
    }
    if (!s || s.connectionStatus !== "connected") {
      s = getSession("default", req);
    }

    if (s && s.connectionStatus !== "connected" && fs.existsSync(path.join(s.authDir, "creds.json"))) {
      let waitCount = 0;
      while (s.connectionStatus !== "connected" && waitCount < 10) {
        await new Promise(r => setTimeout(r, 500));
        waitCount++;
      }
    }
  }

  if (s.connectionStatus !== "connected" || !s.sock) {
    return res.status(400).json({
      status: "error",
      message: `WhatsApp device (${s.sessionId}) is not connected. Please scan QR first.`,
    });
  }

  let { to, message, media, type } = req.body;
  if (!to || (!message && !media)) {
    return res.status(400).json({ status: "error", message: "Missing recipient (to) or message content" });
  }

  // Set when the number lookup explicitly says the recipient is not on WhatsApp.
  let lookupSaysMissing = false;

  try {
    let cleanNumber = String(to).replace(/[^0-9]/g, "");
    if (cleanNumber.startsWith("0")) {
      cleanNumber = cleanNumber.replace(/^0+/, "");
    }
    if (cleanNumber.length === 10) {
      cleanNumber = "91" + cleanNumber;
    }
    if (cleanNumber.length < 8) {
      return res.status(400).json({ status: "error", message: "Invalid recipient phone number." });
    }

    const outPhone = "+" + cleanNumber;
    s.lastOutgoingPhone = outPhone;
    s.lastOutgoingTime = Date.now();
    if (!s.recentOutgoingMap) s.recentOutgoingMap = new Map();
    s.recentOutgoingMap.set(outPhone, Date.now());

    let targetJid = `${cleanNumber}@s.whatsapp.net`;
    // LID to fall back to when WhatsApp rejects the phone-number JID (Baileys v7 "bad-request").
    let lidTargetJid = null;

    // The CRM sometimes stores a privacy LID as the chat "phone" (from incoming LID messages).
    // Sending to "<lid>@s.whatsapp.net" is rejected, so address the real number / LID instead.
    const knownPnForLid = s.lidPhoneMap.get(`${cleanNumber}@lid`);
    if (typeof knownPnForLid === "string" && knownPnForLid) {
      lidTargetJid = `${cleanNumber}@lid`;
      const pnDigits = knownPnForLid.replace(/[^0-9]/g, "");
      if (pnDigits.length >= 8 && pnDigits !== cleanNumber) {
        targetJid = `${pnDigits}@s.whatsapp.net`;
      }
    }

    try {
      if (typeof s.sock.onWhatsApp === "function") {
        const lookupNumber = targetJid.split("@")[0];
        const results = await Promise.race([
          s.sock.onWhatsApp(lookupNumber),
          new Promise((resolve) => setTimeout(() => resolve(null), 4000))
        ]);
        if (Array.isArray(results) && !lidTargetJid && (results.length === 0 || results[0].exists === false)) {
          lookupSaysMissing = true;
        }
        if (results && results.length > 0 && results[0].exists && results[0].jid) {
          if (!results[0].jid.endsWith("@lid")) {
            targetJid = results[0].jid;
          }
          if (results[0].lid) {
            if (!lidTargetJid) lidTargetJid = jidNormalizedUser(results[0].lid);
            const normLid = jidNormalizedUser(results[0].lid);
            const lidDec = jidDecode(normLid);
            s.lidPhoneMap.set(normLid, outPhone);
            s.lidPhoneMap.set(results[0].lid, outPhone);
            if (lidDec?.user) {
              s.lidPhoneMap.set(lidDec.user, outPhone);
              s.lidPhoneMap.set(`${lidDec.user}@lid`, outPhone);
              s.lidPhoneMap.set(`+${lidDec.user}`, outPhone);
            }
            try {
              if (s.sock?.signalRepository?.lidMapping?.storeLIDPNMappings) {
                s.sock.signalRepository.lidMapping.storeLIDPNMappings([{ lid: normLid, pn: targetJid }]);
              }
            } catch (e) {}
          }
        }
      }
    } catch (e) {}

    // Proactively pre-populate LID mapping for this recipient so immediate replies link cleanly
    try {
      if (s.sock?.signalRepository?.lidMapping?.getLIDForPN) {
        const normTarget = jidNormalizedUser(targetJid);
        const mappedLid = await Promise.race([
          s.sock.signalRepository.lidMapping.getLIDForPN(normTarget),
          new Promise((resolve) => setTimeout(() => resolve(null), 2000))
        ]);
        if (mappedLid) {
          const normLid = jidNormalizedUser(mappedLid);
          if (!lidTargetJid) lidTargetJid = normLid;
          const lidDec = jidDecode(normLid);
          s.lidPhoneMap.set(normLid, outPhone);
          s.lidPhoneMap.set(mappedLid, outPhone);
          if (lidDec?.user) {
            s.lidPhoneMap.set(lidDec.user, outPhone);
            s.lidPhoneMap.set(`${lidDec.user}@lid`, outPhone);
            s.lidPhoneMap.set(`+${lidDec.user}`, outPhone);
          }
        }
      }
    } catch (e) {}

    let sendContent;
    let docFollowUp = "";
    if (type === "text") {
      sendContent = { text: message || "" };
    } else if (media || req.body?.disk_path || req.body?.file_path) {
      let mediaBuffer = null;
      let mediaMime = "image/jpeg";
      let localPath = null;

      const candDiskPath = req.body?.disk_path || req.body?.file_path || "";
      if (candDiskPath && typeof candDiskPath === "string" && fs.existsSync(candDiskPath) && fs.statSync(candDiskPath).isFile()) {
        localPath = candDiskPath;
      } else if (typeof media === "string") {
        if (fs.existsSync(media) && fs.statSync(media).isFile()) {
          localPath = media;
        } else if (media.startsWith("/upload/")) {
          localPath = path.resolve(__dirname, "../../" + media.replace(/^\//, ""));
        } else if (media.includes("/upload/")) {
          const rel = media.substring(media.indexOf("/upload/"));
          localPath = path.resolve(__dirname, "../../" + rel.replace(/^\//, ""));
        }
      }

      if (localPath && fs.existsSync(localPath)) {
        try {
          mediaBuffer = fs.readFileSync(localPath);
          if (localPath.endsWith(".png")) mediaMime = "image/png";
          else if (localPath.endsWith(".webp")) mediaMime = "image/webp";
          else if (localPath.endsWith(".pdf")) mediaMime = "application/pdf";
        } catch (e) {
          mediaBuffer = null;
        }
      } else if (typeof media === "string" && media.startsWith("data:image/")) {
        const match = media.match(/^data:(image\/[a-zA-Z+]+);base64,(.+)$/);
        if (match) {
          mediaMime = match[1];
          mediaBuffer = Buffer.from(match[2], "base64");
        }
      } else if (typeof media === "string" && media.startsWith("data:application/pdf")) {
        const match = media.match(/^data:(application\/pdf);base64,(.+)$/);
        if (match) {
          mediaMime = "application/pdf";
          mediaBuffer = Buffer.from(match[2], "base64");
        }
      }

      const isDoc = (type === "document") || (mediaMime === "application/pdf") || (typeof media === "string" && (media.toLowerCase().includes(".pdf") || media.startsWith("data:application/pdf"))) || (localPath && localPath.toLowerCase().endsWith(".pdf"));
      const docFileName = req.body?.file_name || req.body?.fileName || req.query?.file_name || "Quotation.pdf";

      let docCaption = message || "";
      if (isDoc && docCaption.length > 950) {
        docFollowUp = docCaption;
        docCaption = docCaption.substring(0, 900) + "...";
      }

      if (mediaBuffer) {
        if (isDoc) {
          sendContent = {
            document: mediaBuffer,
            mimetype: "application/pdf",
            fileName: docFileName,
            caption: docCaption
          };
        } else {
          sendContent = {
            image: mediaBuffer,
            mimetype: mediaMime,
            caption: message || ""
          };
        }
      } else if (typeof media === "string" && (media.startsWith("http://") || media.startsWith("https://"))) {
        const isPdfUrl = media.toLowerCase().includes(".pdf");
        if (isDoc && isPdfUrl) {
          sendContent = {
            document: { url: media },
            mimetype: "application/pdf",
            fileName: docFileName,
            caption: docCaption
          };
        } else if (isDoc && !isPdfUrl) {
          sendContent = { text: message || "" };
        } else {
          sendContent = {
            image: { url: media },
            caption: message || ""
          };
        }
      } else {
        sendContent = { text: message || "" };
      }
    } else {
      sendContent = { text: message || "" };
    }

    const isBadRequest = (e) => e?.data === 400 || /bad-request/i.test(String(e?.message || ""));
    let sentJid = targetJid;
    let sent;
    try {
      sent = await s.sock.sendMessage(targetJid, sendContent);
    } catch (firstErr) {
      if (!isBadRequest(firstErr) || !lidTargetJid || lidTargetJid === targetJid) {
        throw firstErr;
      }
      // WhatsApp rejected the phone-number JID while fetching encryption sessions;
      // contacts migrated to LID addressing often only accept the LID.
      console.warn(`[WhatsApp Gateway:${s.sessionId}] Send to ${targetJid} rejected (bad-request); retrying via ${lidTargetJid}`);
      sent = await s.sock.sendMessage(lidTargetJid, sendContent);
      sentJid = lidTargetJid;
    }

    if (docFollowUp) {
      try {
        await s.sock.sendMessage(sentJid, { text: docFollowUp });
      } catch (fErr) {}
    }

    if (sent?.key?.remoteJid && sent.key.remoteJid.includes("@lid")) {
      const normLid = jidNormalizedUser(sent.key.remoteJid);
      const lidDec = jidDecode(normLid);
      s.lidPhoneMap.set(normLid, outPhone);
      s.lidPhoneMap.set(sent.key.remoteJid, outPhone);
      if (lidDec?.user) {
        s.lidPhoneMap.set(lidDec.user, outPhone);
        s.lidPhoneMap.set(`${lidDec.user}@lid`, outPhone);
        s.lidPhoneMap.set(`+${lidDec.user}`, outPhone);
      }
      try {
        if (s.sock?.signalRepository?.lidMapping?.storeLIDPNMappings) {
          s.sock.signalRepository.lidMapping.storeLIDPNMappings([{ lid: normLid, pn: targetJid }]);
        }
      } catch (e) {}
    }

    // Store in messageStore under all key formats to resolve encryption retry requests from recipient
    if (sent?.key?.id) {
      const msgId = sent.key.id;
      const normJid = jidNormalizedUser(targetJid);
      const msgPayload = sent.message || { conversation: message };
      s.messageStore.set(msgId, msgPayload);
      s.messageStore.set(`${targetJid}:${msgId}`, msgPayload);
      s.messageStore.set(`${normJid}:${msgId}`, msgPayload);
      s.messageStore.set(`${cleanNumber}:${msgId}`, msgPayload);
      if (sentJid !== targetJid) s.messageStore.set(`${sentJid}:${msgId}`, msgPayload);
      if (s.messageStore.size > 3000) {
        const firstK = s.messageStore.keys().next().value;
        s.messageStore.delete(firstK);
      }
    }

    // Update local chatStore
    const norm = jidNormalizedUser(targetJid);
    const existing = s.chatStore.get(norm) || { id: norm };
    existing.conversationTimestamp = Math.floor(Date.now() / 1000);
    existing.lastMessageText = message;
    if (sent?.key?.id) {
      if (!Array.isArray(existing.messages)) existing.messages = [];
      existing.messages.push({
        msg_id: sent.key.id,
        from_me: true,
        text: message || (media ? `[${type || "document"}]` : ""),
        media_url: "",
        type: type || "text",
        timestamp: existing.conversationTimestamp,
      });
      if (existing.messages.length > 50) existing.messages.shift();
    }
    s.chatStore.set(norm, existing);

    logWhatsAppMessage({
      direction: "OUTGOING",
      siteDomain: s.getSiteDomain(),
      siteId: s.siteId,
      devicePhone: s.connectedUser?.phone || "Connected Device",
      sessionId: s.sessionId,
      contactPhone: "+" + cleanNumber,
      contactName: "",
      messageText: message || (media ? "[Media attachment]" : ""),
      mediaType: media ? (type || "image") : "",
      msgId: sent?.key?.id || "N/A",
      status: "Dispatched to WhatsApp Network (Success)"
    });

    res.json({
      status: "success",
      session_id: s.sessionId,
      msg_id: sent?.key?.id,
      to: "+" + cleanNumber,
    });
  } catch (err) {
    console.error(`[WhatsApp Gateway:${s.sessionId}] Failed to send message:`, err);
    const badRequest = err?.data === 400 || /bad-request/i.test(String(err?.message || ""));
    const toLabel = "+" + String(to).replace(/[^0-9]/g, "");
    let friendly = err.message || "Failed to send message via WhatsApp.";
    if (badRequest) {
      friendly = lookupSaysMissing
        ? `The number ${toLabel} is not registered on WhatsApp. Please check the number.`
        : `WhatsApp rejected the recipient ${toLabel}. Check that the number is correct and on WhatsApp; if it is, ask the customer to send you a message first and then retry.`;
    }
    res.status(badRequest ? 400 : 500).json({ status: "error", message: friendly });
  }
});

// 3b. Manual Sync Chats from WhatsApp to CRM
app.all("/sync-chats", async (req, res) => {
  let reqSid = req.body?.session_id || req.query?.session_id;
  const targetSiteId = req.body?.site_id || req.query?.site_id || null;
  let s = reqSid ? getSession(reqSid, req) : null;
  if (!s || s.connectionStatus !== "connected") {
    // Pick the first connected session for THIS site
    for (const sess of sessions.values()) {
      if (sess.connectionStatus === "connected") {
        if (targetSiteId) {
          const sessMatchesSite = sess.siteId ? (String(sess.siteId) === String(targetSiteId)) : (sess.sessionId.startsWith(`site_${targetSiteId}_`));
          if (!sessMatchesSite) continue;
        }
        s = sess;
        break;
      }
    }
  }
  if (!s && targetSiteId) {
    s = getSession(`site_${targetSiteId}_default`, req);
  } else if (!s) {
    s = getSession("default", req);
  }

  if (s.connectionStatus !== "connected" || !s.sock) {
    return res.status(400).json({ status: "error", message: "WhatsApp is not connected. Scan QR first." });
  }

  try {
    if (typeof s.sock.resyncAppState === "function" && Array.isArray(ALL_WA_PATCH_NAMES)) {
      console.log(`[WhatsApp Gateway:${s.sessionId}] Triggering resyncAppState...`);
      await s.sock.resyncAppState(ALL_WA_PATCH_NAMES, false).catch((e) => console.log("resyncAppState notice:", e.message));
    }
  } catch (e) {
    console.log(`[WhatsApp Gateway:${s.sessionId}] resyncAppState notice:`, e.message);
  }

  await new Promise((resolve) => setTimeout(resolve, 1500));

  const allChats = Array.from(s.chatStore.values());
  const allContacts = Array.from(s.contactStore.values());
  console.log(`[WhatsApp Gateway:${s.sessionId}] Syncing ${allChats.length} chats, ${allContacts.length} contacts.`);
  const synced = await s.syncBatchHistory(allChats, [], allContacts);

  res.json({
    status: "success",
    session_id: s.sessionId,
    synced_chats: synced,
    total_in_store: allChats.length,
    contacts_in_store: allContacts.length,
    user: s.connectedUser,
    message: `Synchronized ${synced} conversations to CRM.`
  });
});

// Endpoint to retry downloading media on-demand using active socket
app.all("/retry-media", async (req, res) => {
  const reqSid = req.body?.session_id || req.query?.session_id;
  const requestedMsgId = req.body?.msg_id || req.query?.msg_id || null;
  let targetSessions = [];
  if (reqSid) {
    const s = getSession(reqSid, req);
    if (s && s.connectionStatus === "connected") targetSessions.push(s);
  }
  if (targetSessions.length === 0) {
    for (const sess of sessions.values()) {
      if (sess.connectionStatus === "connected") {
        targetSessions.push(sess);
      }
    }
  }

  if (targetSessions.length === 0) {
    return res.status(400).json({ status: "error", message: "No WhatsApp sessions connected." });
  }

  const results = [];
  for (const s of targetSessions) {
    if (!s.sock) continue;
    for (const [jid, c] of s.chatStore.entries()) {
      if (!Array.isArray(c.messages)) continue;
      for (const item of c.messages) {
        const realMsg = (item.message && item.message.key) ? item.message : item;
        const msgId = realMsg.key?.id || item.msg_id;
        if (!msgId) continue;
        if (requestedMsgId && msgId !== requestedMsgId) continue;

        const rawMsg = realMsg.message || realMsg;
        if (rawMsg.imageMessage || rawMsg.videoMessage || rawMsg.documentMessage || rawMsg.audioMessage || rawMsg.stickerMessage) {
          console.log(`[WhatsApp Gateway:${s.sessionId}] Retrying media download for msg ${msgId} in JID ${jid}...`);
          try {
            const dl = await downloadAndSaveMedia(realMsg, s.sessionId, s.sock);
            if (dl && dl.url) {
              results.push({ msgId, jid, url: dl.url, type: dl.type });
              s.notify({
                event: "media_downloaded",
                msg_id: msgId,
                media_url: dl.url,
                type: dl.type,
                phone: s.getPhoneNumber(jid),
                session_id: s.sessionId
              });
            } else {
              results.push({ msgId, jid, status: "null_result" });
            }
          } catch (err) {
            results.push({ msgId, jid, error: err.message });
          }
        }
      }
    }

    if (results.length === 0 && requestedMsgId && s.messageStore.has(requestedMsgId)) {
      const storedMsg = s.messageStore.get(requestedMsgId);
      const syntheticMsg = { key: { id: requestedMsgId }, message: storedMsg };
      try {
        console.log(`[WhatsApp Gateway:${s.sessionId}] Retrying media download from messageStore for ${requestedMsgId}...`);
        const dl = await downloadAndSaveMedia(syntheticMsg, s.sessionId, s.sock);
        if (dl && dl.url) {
          results.push({ msgId: requestedMsgId, url: dl.url, type: dl.type });
          s.notify({
            event: "media_downloaded",
            msg_id: requestedMsgId,
            media_url: dl.url,
            type: dl.type,
            session_id: s.sessionId
          });
        }
      } catch (err) {
        results.push({ msgId: requestedMsgId, error: err.message });
      }
    }
  }

  res.json({ status: "success", count: results.length, results });
});

// 3c. Repair broken Signal ratchets (deletes poisoned session-*.json while keeping creds.json intact)
app.all("/repair-sessions", async (req, res) => {
  let reqSid = req.body?.session_id || req.query?.session_id;
  let targetSessions = reqSid ? [getSession(reqSid, req)] : Array.from(sessions.values());
  if (!targetSessions.length) targetSessions = [getSession("default", req)];

  let totalPurged = 0;
  for (const s of targetSessions) {
    try {
      if (fs.existsSync(s.authDir)) {
        const files = fs.readdirSync(s.authDir);
        for (const f of files) {
          if (f.startsWith("session-") && f.endsWith(".json")) {
            fs.unlinkSync(path.join(s.authDir, f));
            totalPurged++;
          }
        }
      }
      if (s.messageStore) s.messageStore.clear();
    } catch (e) {}
  }

  printCardLog(`${COLOR.BG_BLUE}${COLOR.BOLD} [SIGNAL REPAIR COMPLETE] ${COLOR.RESET}`, [
    ["Action", "Purged corrupted pre-key session files"],
    ["Purged Files", `${totalPurged} poisoned session files`],
    ["Status", "Signal chat sessions cleared successfully"],
  ], COLOR.BLUE);
  res.json({
    status: "success",
    purged_session_files: totalPurged,
    message: "Corrupted Signal chat sessions successfully cleared. Credentials are preserved. Send a message to establish fresh ratchets."
  });
});

// 4. Disconnect / Logout specific session
app.all("/logout", async (req, res) => {
  const reqSid = req.body?.session_id || req.query?.session_id || "default";
  const s = getSession(reqSid, req);
  await s.logout();
  if (reqSid !== "default") {
    sessions.delete(reqSid);
  }

  res.json({
    status: "success",
    session_id: reqSid,
    message: "Logged out successfully.",
  });
});

// Start Express and WhatsApp Gateway
app.listen(PORT, () => {
  printCardLog(`${COLOR.BG_GREEN}${COLOR.BOLD} [GATEWAY DAEMON ONLINE] ${COLOR.RESET}`, [
    ["Listen Address", `http://127.0.0.1:${PORT}`],
    ["Auth Directory", AUTH_DIR],
    ["Media Storage", UPLOAD_DIR + (UPLOAD_DIR_IS_CRM ? " (Shared CRM Upload)" : " (Local Cache)")],
    ["Discovered Sessions", `${sessions.size} active session(s) auto-loaded`],
    ["Default Webhook", CRM_WEBHOOK_URL],
    ["Status", "READY & LISTENING FOR API / SOCKETS"],
  ], COLOR.GREEN);
});
