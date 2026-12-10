#!/usr/bin/env node
/**
 * Verify crm.petralian.com login page does not expose Google OAuth client secrets.
 * Perfex exposes google_client_id (public) and google_api (Maps API key) in JS by design.
 *
 * Usage: node scripts/audit-crm-oauth.mjs
 */

const LOGIN_URL = "https://crm.petralian.com/authentication/login";

/** Google OAuth client secrets issued since ~2021 use this prefix. */
const CLIENT_SECRET_PATTERN = /GOCSPX-[A-Za-z0-9_-]+/;
const CLIENT_ID_PATTERN =
  /[0-9]+-[a-z0-9]+\.apps\.googleusercontent\.com/;

let failed = false;

function pass(msg) {
  console.log(`✓ ${msg}`);
}

function fail(msg) {
  console.error(`✗ ${msg}`);
  failed = true;
}

console.log("CRM Google OAuth exposure audit\n");

try {
  const res = await fetch(LOGIN_URL, { redirect: "follow" });
  const html = await res.text();

  if (!res.ok) {
    fail(`login page HTTP ${res.status}`);
  } else {
    pass(`login page HTTP ${res.status}`);
  }

  if (CLIENT_SECRET_PATTERN.test(html)) {
    fail(
      "login page HTML contains a GOCSPX-* value (OAuth client secret — must never be public)",
    );
  } else {
    pass("no GOCSPX-* client secret in login page HTML");
  }

  const clientIdInWrongSlot = html.match(
    /google_api:\s*["']([0-9]+-[a-z0-9]+\.apps\.googleusercontent\.com)["']/,
  );
  if (clientIdInWrongSlot) {
    fail(
      "google_api (Maps key slot) contains an OAuth client ID — fix Perfex Settings → Google",
    );
  } else {
    pass("google_api slot is not holding an OAuth client ID");
  }

  const exposedClientId = html.match(
    /google_client_id:\s*["']([^"']+)["']/,
  );
  if (exposedClientId) {
    const value = exposedClientId[1];
    if (CLIENT_SECRET_PATTERN.test(value)) {
      fail("google_client_id slot contains GOCSPX secret format");
    } else if (!CLIENT_ID_PATTERN.test(value) && value !== "") {
      fail(`google_client_id has unexpected format (${value.slice(0, 20)}…)`);
    } else if (value === "") {
      pass("google_client_id empty (picker disabled or not configured)");
    } else {
      pass("google_client_id is a public OAuth client ID (expected for Perfex)");
    }
  } else {
    fail("could not parse google_client_id from login page");
  }
} catch (err) {
  fail(String(err.message || err));
}

if (failed) process.exit(1);
console.log("\nPass — no OAuth client secret exposed on CRM login page.");