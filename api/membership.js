'use strict';

const crypto = require('node:crypto');
const { neon } = require('@neondatabase/serverless');

const CATEGORIES = new Set([
  'General Member',
  'Social Worker',
  'Volunteer Member',
  'Community Member',
]);
const STATUSES = new Set([
  'application_submitted',
  'payment_pending',
  'verification_pending',
  'membership_approved',
  'certificate_issued',
  'rejected',
  'suspended',
]);
const COOKIE_NAME = 'amf_admin';
const SESSION_SECONDS = 30 * 60;

function respond(res, status, body) {
  res.statusCode = status;
  res.setHeader('Content-Type', 'application/json; charset=utf-8');
  res.setHeader('Cache-Control', 'no-store, private');
  res.setHeader('X-Content-Type-Options', 'nosniff');
  res.setHeader('X-Frame-Options', 'DENY');
  res.setHeader('Referrer-Policy', 'no-referrer');
  res.end(JSON.stringify(body));
}

function getSql() {
  if (!process.env.DATABASE_URL) {
    const error = new Error('Membership database is not configured. Add DATABASE_URL in Vercel project settings.');
    error.status = 503;
    throw error;
  }
  return neon(process.env.DATABASE_URL);
}

function requiredEnv(name) {
  const value = process.env[name];
  if (!value) {
    const error = new Error(`Server configuration is incomplete: ${name} is missing.`);
    error.status = 503;
    throw error;
  }
  return value;
}

function text(value, maxLength) {
  if (typeof value !== 'string' && typeof value !== 'number') return '';
  return String(value).replace(/[\u0000-\u001f\u007f]/g, ' ').replace(/\s+/g, ' ').trim().slice(0, maxLength);
}

function parseBody(req) {
  if (req.body && typeof req.body === 'object' && !Buffer.isBuffer(req.body)) return req.body;
  if (typeof req.body === 'string') {
    try { return JSON.parse(req.body); } catch { return {}; }
  }
  return {};
}

function queryValue(req, key) {
  const value = req.query?.[key];
  return typeof value === 'string' ? value : '';
}

function base64url(value) {
  return Buffer.from(value).toString('base64url');
}

function sign(value, secret) {
  return crypto.createHmac('sha256', secret).update(value).digest('base64url');
}

function safeEqual(left, right) {
  const a = Buffer.from(String(left));
  const b = Buffer.from(String(right));
  return a.length === b.length && crypto.timingSafeEqual(a, b);
}

function makeSession(payload) {
  const secret = requiredEnv('ADMIN_SESSION_SECRET');
  const encoded = base64url(JSON.stringify(payload));
  return `${encoded}.${sign(encoded, secret)}`;
}

function readSession(req) {
  const cookie = (req.headers.cookie || '').split(';').map(part => part.trim())
    .find(part => part.startsWith(`${COOKIE_NAME}=`));
  if (!cookie) return null;
  const token = cookie.slice(COOKIE_NAME.length + 1);
  const [encoded, signature] = token.split('.');
  if (!encoded || !signature || !safeEqual(sign(encoded, requiredEnv('ADMIN_SESSION_SECRET')), signature)) return null;
  try {
    const payload = JSON.parse(Buffer.from(encoded, 'base64url').toString('utf8'));
    if (!payload || payload.expires < Date.now() || typeof payload.csrf !== 'string') return null;
    return payload;
  } catch {
    return null;
  }
}

function setSessionCookie(res, payload) {
  res.setHeader('Set-Cookie',
    `${COOKIE_NAME}=${makeSession(payload)}; Path=/; Max-Age=${SESSION_SECONDS}; HttpOnly; Secure; SameSite=Strict`);
}

function clearSessionCookie(res) {
  res.setHeader('Set-Cookie', `${COOKIE_NAME}=; Path=/; Max-Age=0; HttpOnly; Secure; SameSite=Strict`);
}

function verifyOrigin(req) {
  const origin = req.headers.origin;
  if (!origin) return true;
  const expectedHost = req.headers['x-forwarded-host'] || req.headers.host;
  try {
    return new URL(origin).host === expectedHost;
  } catch {
    return false;
  }
}

function requireCsrf(req, session) {
  if (!session || !safeEqual(req.headers['x-csrf-token'] || '', session.csrf)) {
    const error = new Error('Your session expired. Refresh the page and try again.');
    error.status = 403;
    throw error;
  }
}

function requireAdmin(req) {
  const session = readSession(req);
  if (!session || session.admin !== true || !session.email) {
    const error = new Error('Administrator sign-in required.');
    error.status = 401;
    throw error;
  }
  return session;
}

function passwordMatches(password, storedHash) {
  const [algorithm, salt, hash] = String(storedHash || '').split('$');
  if (algorithm !== 'scrypt' || !salt || !hash) return false;
  const expected = Buffer.from(hash, 'base64url');
  const actual = crypto.scryptSync(password, Buffer.from(salt, 'base64url'), expected.length, { N: 16384, r: 8, p: 1 });
  return actual.length === expected.length && crypto.timingSafeEqual(actual, expected);
}

function ipHash(req) {
  const address = req.headers['x-real-ip'] || req.socket?.remoteAddress || 'unknown';
  return crypto.createHmac('sha256', requiredEnv('ADMIN_SESSION_SECRET')).update(String(address)).digest('hex');
}

function statusLabel(status) {
  return ({
    application_submitted: 'Application Submitted',
    payment_pending: 'Payment Pending',
    verification_pending: 'Verification Pending',
    membership_approved: 'Membership Approved',
    certificate_issued: 'Certificate Issued',
    rejected: 'Rejected',
    suspended: 'Suspended',
  })[status] || 'Application Submitted';
}

async function handle(req, res) {
  const method = req.method || 'GET';
  const action = queryValue(req, 'action');
  const sql = getSql();

  if (method !== 'GET' && !verifyOrigin(req)) {
    return respond(res, 403, { error: 'Request origin was not accepted.' });
  }

  if (action === 'csrf' && method === 'GET') {
    const session = readSession(req);
    const next = session || { csrf: crypto.randomBytes(32).toString('hex'), expires: Date.now() + SESSION_SECONDS * 1000 };
    if (session) next.expires = Date.now() + SESSION_SECONDS * 1000;
    setSessionCookie(res, next);
    return respond(res, 200, { csrf: next.csrf });
  }

  if (action === 'application' && method === 'POST') {
    const data = parseBody(req);
    const fullName = text(data.full_name, 120);
    let mobile = text(data.mobile, 24).replace(/[\s\-()]/g, '');
    mobile = mobile.replace(/^(?:\+91|91|0)(?=[6-9]\d{9}$)/, '');
    const email = text(data.email, 190);
    const city = text(data.city, 100);
    const district = text(data.district, 100);
    const state = text(data.state, 100);
    const category = text(data.category, 40);
    const amount = Number(data.amount);
    const message = text(data.message, 500);
    if (fullName.length < 2 || !/^[6-9]\d{9}$/.test(mobile) || !city || !district || !state ||
        !CATEGORIES.has(category) || !Number.isSafeInteger(amount) || amount < 1001 ||
        (email && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email))) {
      return respond(res, 422, { error: 'Check the required details. Membership contribution must be at least ₹1,001.' });
    }
    const token = crypto.randomBytes(32).toString('hex');
    const registrationDate = new Intl.DateTimeFormat('en-CA', {
      timeZone: 'Asia/Kolkata', year: 'numeric', month: '2-digit', day: '2-digit',
    }).format(new Date());
    const rows = await sql`
      INSERT INTO membership_applications
        (access_token_hash, full_name, mobile, email, city, district, state, category,
         contribution_amount, registration_date, application_message, status)
      VALUES
        (${crypto.createHash('sha256').update(token).digest('hex')}, ${fullName}, ${mobile},
         ${email || null}, ${city}, ${district}, ${state}, ${category}, ${amount},
         ${registrationDate}, ${message || null}, 'application_submitted')
      RETURNING id
    `;
    return respond(res, 201, { token, registration_date: registrationDate, status: 'Application Submitted' });
  }

  if (action === 'status' && method === 'POST') {
    const token = parseBody(req).token;
    if (typeof token !== 'string' || !/^[a-f0-9]{64}$/.test(token)) {
      return respond(res, 422, { error: 'The membership status link is invalid.' });
    }
    const rows = await sql`
      SELECT full_name, category, contribution_amount, registration_date, city, district, state,
             status, member_id, certificate_number, approved_at, issued_at
      FROM membership_applications WHERE access_token_hash =
        ${crypto.createHash('sha256').update(token).digest('hex')}
    `;
    if (!rows.length) return respond(res, 404, { error: 'Membership application not found.' });
    const application = rows[0];
    return respond(res, 200, {
      ...application,
      registration_date: String(application.registration_date).slice(0, 10),
      approved_at: application.approved_at ? new Date(application.approved_at).toISOString() : null,
      issued_at: application.issued_at ? new Date(application.issued_at).toISOString() : null,
      status_label: statusLabel(application.status),
      ngo_name: process.env.NGO_NAME || 'Ayush Menat Foundation',
      founder_name: process.env.FOUNDER_NAME || 'Mahendra Menat (M S)',
      founder_name_gu: process.env.FOUNDER_NAME_GU || 'મહેન્દ્ર મેણાત (M S)',
      founder_location_gu: process.env.FOUNDER_LOCATION_GU || 'નવાઘરા, મેઘરજ, અરવલ્લી, ગુજરાત — ૩૮૩૩૫૦',
    });
  }

  if (action === 'verify' && method === 'GET') {
    const certificate = text(queryValue(req, 'certificate') || queryValue(req, 'member_id'), 40);
    const rows = await sql`
      SELECT member_id, certificate_number, full_name, category, issued_at, status
      FROM membership_applications
      WHERE (member_id = ${certificate} OR certificate_number = ${certificate})
        AND certificate_number IS NOT NULL
        AND status IN ('certificate_issued', 'suspended')
    `;
    if (!rows.length) return respond(res, 404, { verified: false, error: 'No issued membership certificate found for that ID.' });
    const member = rows[0];
    if (member.status === 'suspended') {
      return respond(res, 200, {
        verified: false, revoked: true, certificate_number: member.certificate_number, status: 'Revoked',
      });
    }
    return respond(res, 200, {
      verified: true,
      member_id: member.member_id,
      certificate_number: member.certificate_number,
      full_name: member.full_name,
      category: member.category,
      issued_at: member.issued_at ? new Date(member.issued_at).toISOString() : null,
      status: 'Certificate Issued',
    });
  }

  if (action === 'admin_login' && method === 'POST') {
    const session = readSession(req);
    requireCsrf(req, session);
    const data = parseBody(req);
    const email = text(data.email, 190).toLowerCase();
    const password = typeof data.password === 'string' ? data.password : '';
    const adminEmail = requiredEnv('ADMIN_EMAIL').toLowerCase();
    const passwordHash = requiredEnv('ADMIN_PASSWORD_HASH');
    const sessionSecret = requiredEnv('ADMIN_SESSION_SECRET');
    const hashedAddress = ipHash(req);
    const now = Math.floor(Date.now() / 1000);
    const rows = await sql`SELECT attempt_count, window_started_at, locked_until
      FROM membership_admin_login_throttle WHERE address_hash = ${hashedAddress}`;
    if (rows[0]?.locked_until && Number(rows[0].locked_until) > now) {
      return respond(res, 429, { error: 'Too many sign-in attempts. Wait 15 minutes before trying again.' });
    }
    const emailValid = safeEqual(email, adminEmail);
    const passwordValid = passwordMatches(password, passwordHash);
    if (!emailValid || !passwordValid) {
      const current = rows[0];
      const windowStarted = current && now - Number(current.window_started_at) < 900
        ? Number(current.window_started_at) : now;
      const attempts = current && windowStarted === Number(current.window_started_at)
        ? Number(current.attempt_count) + 1 : 1;
      const lockedUntil = attempts >= 5 ? now + 900 : null;
      await sql`
        INSERT INTO membership_admin_login_throttle (address_hash, attempt_count, window_started_at, locked_until)
        VALUES (${hashedAddress}, ${attempts}, ${windowStarted}, ${lockedUntil})
        ON CONFLICT (address_hash) DO UPDATE SET
          attempt_count = EXCLUDED.attempt_count,
          window_started_at = EXCLUDED.window_started_at,
          locked_until = EXCLUDED.locked_until
      `;
      await new Promise(resolve => setTimeout(resolve, 350));
      return respond(res, attempts >= 5 ? 429 : 401, {
        error: attempts >= 5 ? 'Too many sign-in attempts. Wait 15 minutes before trying again.' : 'The email or password was not accepted.',
      });
    }
    await sql`DELETE FROM membership_admin_login_throttle WHERE address_hash = ${hashedAddress}`;
    const csrf = crypto.randomBytes(32).toString('hex');
    const expires = Date.now() + SESSION_SECONDS * 1000;
    const next = { admin: true, email: adminEmail, csrf, expires };
    setSessionCookie(res, next);
    await sql`INSERT INTO membership_audit_logs (administrator, action, summary)
      VALUES (${adminEmail}, 'admin_login', 'Administrator signed in.')`;
    return respond(res, 200, { csrf });
  }

  if (action.startsWith('admin_')) {
    const session = requireAdmin(req);
    if (action === 'admin_logout' && method === 'POST') {
      requireCsrf(req, session);
      await sql`INSERT INTO membership_audit_logs (administrator, action, summary)
        VALUES (${session.email}, 'admin_logout', 'Administrator signed out.')`;
      clearSessionCookie(res);
      return respond(res, 200, { ok: true });
    }
    if (action === 'admin_dashboard' && method === 'GET') {
      const stats = await sql`
        SELECT COUNT(*) AS applications,
          COUNT(*) FILTER (WHERE status IN ('application_submitted','payment_pending','verification_pending')) AS pending,
          COUNT(*) FILTER (WHERE status IN ('membership_approved','certificate_issued')) AS approved,
          COUNT(*) FILTER (WHERE status = 'certificate_issued') AS certificates,
          COUNT(*) FILTER (WHERE status = 'rejected') AS rejected,
          COUNT(*) FILTER (WHERE status = 'suspended') AS suspended
        FROM membership_applications
      `;
      const monthly = await sql`
        SELECT TO_CHAR(DATE_TRUNC('month', created_at), 'YYYY-MM') AS month, COUNT(*) AS applications
        FROM membership_applications
        WHERE created_at >= DATE_TRUNC('month', NOW()) - INTERVAL '5 months'
        GROUP BY DATE_TRUNC('month', created_at)
        ORDER BY DATE_TRUNC('month', created_at)
      `;
      const activity = await sql`
        SELECT id, action, application_id, summary, created_at
        FROM membership_audit_logs ORDER BY id DESC LIMIT 50
      `;
      const memberships = Object.fromEntries(Object.entries(stats[0] || {}).map(([key, value]) => [key, Number(value || 0)]));
      return respond(res, 200, {
        memberships,
        monthly_memberships: monthly,
        recent_activity: activity,
        connected_modules: { memberships: true, donations: false, volunteers: false, content: false },
      });
    }
    if (action === 'admin_list' && method === 'GET') {
      const term = text(queryValue(req, 'q'), 100);
      const status = queryValue(req, 'status');
      const filteredStatus = STATUSES.has(status) ? status : null;
      const applications = await sql`
        SELECT id, member_id, certificate_number, full_name, mobile, email, city, district, state,
               category, contribution_amount, registration_date, status, payment_reference, created_at
        FROM membership_applications
        WHERE (${term} = '' OR full_name ILIKE ${`%${term}%`} OR mobile ILIKE ${`%${term}%`}
          OR COALESCE(member_id, '') ILIKE ${`%${term}%`} OR city ILIKE ${`%${term}%`} OR district ILIKE ${`%${term}%`})
          AND (${filteredStatus}::text IS NULL OR status = ${filteredStatus})
        ORDER BY created_at DESC LIMIT 500
      `;
      return respond(res, 200, { applications });
    }
    if (action === 'admin_transition' && method === 'POST') {
      requireCsrf(req, session);
      const data = parseBody(req);
      const id = Number(data.id);
      const transition = text(data.transition, 40);
      const paymentReference = text(data.payment_reference, 120) || null;
      if (!Number.isSafeInteger(id) || id < 1 ||
          !['payment_pending', 'verify_payment', 'approve', 'issue_certificate', 'reject', 'suspend', 'revoke_certificate'].includes(transition)) {
        return respond(res, 422, { error: 'Invalid membership action.' });
      }
      const rows = await sql`SELECT id, member_id, certificate_number, status, payment_verified_at
        FROM membership_applications WHERE id = ${id}`;
      const current = rows[0];
      if (!current) return respond(res, 404, { error: 'Membership application not found.' });
      const now = new Date();
      const year = new Intl.DateTimeFormat('en', { timeZone: 'Asia/Kolkata', year: 'numeric' }).format(now);
      let updated;
      let auditAction;
      let summary;
      if (transition === 'payment_pending' && current.status === 'application_submitted') {
        updated = await sql`UPDATE membership_applications SET status='payment_pending', updated_at=NOW()
          WHERE id=${id} AND status='application_submitted' RETURNING id`;
        auditAction='payment_pending'; summary='Marked membership application payment as pending.';
      } else if (transition === 'verify_payment' && current.status === 'payment_pending') {
        updated = await sql`UPDATE membership_applications SET status='verification_pending',
          payment_reference=${paymentReference}, payment_verified_at=NOW(), updated_at=NOW()
          WHERE id=${id} AND status='payment_pending' RETURNING id`;
        auditAction='payment_verified'; summary='Administrator recorded payment verification.';
      } else if (transition === 'approve' && current.status === 'verification_pending' && current.payment_verified_at) {
        const memberId=`NGO-MEM-${year}-${String(id).padStart(4,'0')}`;
        updated = await sql`UPDATE membership_applications SET status='membership_approved',
          member_id=${memberId}, approved_at=NOW(), updated_at=NOW()
          WHERE id=${id} AND status='verification_pending' AND payment_verified_at IS NOT NULL AND member_id IS NULL RETURNING id`;
        auditAction='membership_approved'; summary=`Approved membership and assigned member ID ${memberId}.`;
      } else if (transition === 'issue_certificate' && current.status === 'membership_approved' &&
          current.payment_verified_at && current.member_id) {
        const certificateNumber=`NGO-CERT-${year}-${String(id).padStart(4,'0')}`;
        updated = await sql`UPDATE membership_applications SET status='certificate_issued',
          certificate_number=${certificateNumber}, issued_at=NOW(), updated_at=NOW()
          WHERE id=${id} AND status='membership_approved' AND payment_verified_at IS NOT NULL
            AND member_id IS NOT NULL AND certificate_number IS NULL RETURNING id`;
        auditAction='certificate_issued'; summary=`Issued official certificate ${certificateNumber} for ${current.member_id}.`;
      } else if (transition === 'reject' && ['application_submitted','payment_pending','verification_pending'].includes(current.status)) {
        updated = await sql`UPDATE membership_applications SET status='rejected', updated_at=NOW()
          WHERE id=${id} AND status IN ('application_submitted','payment_pending','verification_pending') RETURNING id`;
        auditAction='membership_rejected'; summary='Rejected a membership application.';
      } else if (transition === 'suspend' && current.status === 'membership_approved') {
        updated = await sql`UPDATE membership_applications SET status='suspended', updated_at=NOW()
          WHERE id=${id} AND status='membership_approved' RETURNING id`;
        auditAction='membership_suspended'; summary='Suspended an approved member.';
      } else if ((transition === 'suspend' || transition === 'revoke_certificate') && current.status === 'certificate_issued') {
        updated = await sql`UPDATE membership_applications SET status='suspended', updated_at=NOW()
          WHERE id=${id} AND status='certificate_issued' RETURNING id`;
        auditAction='certificate_revoked'; summary=`Revoked certificate ${current.certificate_number}.`;
      } else {
        return respond(res, 409, { error: 'This action is not allowed for the application’s current status.' });
      }
      if (!updated.length) return respond(res, 409, { error: 'The record changed. Refresh and retry the action.' });
      await sql`INSERT INTO membership_audit_logs (administrator, action, application_id, summary)
        VALUES (${session.email}, ${auditAction}, ${id}, ${summary})`;
      return respond(res, 200, { ok: true });
    }
  }
  return respond(res, 404, { error: 'Unknown membership request.' });
}

module.exports = async function handler(req, res) {
  try {
    await handle(req, res);
  } catch (error) {
    console.error('Membership API error:', error);
    respond(res, Number.isInteger(error.status) ? error.status : 500, {
      error: Number.isInteger(error.status)
        ? error.message
        : 'Membership service is unavailable. Check server configuration and database connectivity.',
    });
  }
};
