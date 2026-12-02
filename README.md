# Ayush Menat Foundation — Website

Files
- `index.html` — the main website (HTML + CSS + JS, one file)
- `assets/` — logo, founder photo, UPI QR image, favicon
- `admin.html` — Vercel-compatible administrator interface (`/admin`)
- `api/membership.js` — Vercel serverless API for applications, status, verification and admin actions
- `vercel-schema.sql` — PostgreSQL schema for the Vercel/Neon membership backend
- `membership-api.php` and `membership-admin.php` — legacy PHP/MySQL backend, for PHP-capable hosting
- `membership-status.html` — applicant status and certificate/preview portal
- `certificate-verification.html` — public certificate validity lookup
- `membership-schema.sql` — legacy PHP/MySQL schema
- `membership-dashboard-migration.sql` — migration for databases created from the earlier membership schema
- `membership-config.example.php` — private database/admin configuration template

Open `index.html` in a browser to preview the static design (internet needed for fonts and GSAP animations). The live membership backend must be configured before applications, admin verification and official certificate issue can work.

## 1. Change name, phone, email, links
Open `index.html` and edit the **CONFIG** block near the top (search for `CONFIG`).
Every name, number and link on the page is filled from there:
NGO_NAME, NGO_SHORT_NAME, NGO_TAGLINE, FOUNDER_*, WHATSAPP_NUMBER, CONTACT_PHONE,
CONTACT_EMAIL, OFFICE_ADDRESS, GOOGLE_MAPS_URL, INSTAGRAM_URL, FACEBOOK_URL, YOUTUBE_URL,
UPI_ID, UPI_PAYEE_NAME, PAYMENT_QR_IMAGE, MIN_DONATION, MIN_MEMBERSHIP_AMOUNT, DONATION_AMOUNTS, MEMBERSHIP_AMOUNTS.

Donation and membership are separate:
- Donations start at ₹10. Presets: ₹10, ₹51, ₹101, ₹501 and ₹1,001; custom donations must be at least ₹10.
- Membership applications start at ₹1,001. Presets: ₹1,001, ₹1,501, ₹2,001 and ₹5,001; custom membership contributions must be at least ₹1,001.
- Both forms use the configurable `WHATSAPP_NUMBER` for confirmation and payment coordination.
- Membership categories are General Member, Social Worker, Volunteer Member and Community Member.

- Email still empty → add `CONTACT_EMAIL`.
- WhatsApp number format: country code + number, digits only (`919978436874`).
- Founder bio / message: replace the `[... to be added]` placeholders in CONFIG with real text.
- Page `<title>`/meta tags at the top of the file: change if the name changes.

## 2. Replace images
- Logo: replace `assets/logo-full.webp` and `assets/logo-emblem.png` (emblem = transparent PNG).
- Founder: replace `assets/founder.webp`.
- Gallery: put real photos in `assets/` and replace the dashed placeholder `<figure>` blocks with `<figure><img src="assets/gallery-1.jpg" alt="…"></figure>`.
- Testimonials / impact numbers: edit only with real, verified content.

## 3. Payments — how it works now
1. **WhatsApp coordination** — active. Form → WhatsApp message → team replies.
2. **Direct UPI / QR** — active, using the QR and UPI ID you provided.
   IMPORTANT: that QR belongs to the account holder **"Samkit Jansari"** (a personal UPI account), so donors will see that name in their UPI app. The site discloses this. If the foundation has its own bank account, replace `UPI_ID`, `UPI_PAYEE_NAME` and `assets/upi-qr.jpg` with the foundation's account, so donors see the foundation's name.
3. **Payment gateway** — shown as "Not configured". No automatic receipts exist.

### Connect a real gateway (Razorpay / Cashfree / PayU)
Requires a registered entity + KYC with the provider, and a small backend (a gateway secret key must never be placed in `index.html`).
1. Create the account and get API keys.
2. On a server (Node/PHP/serverless function) create an order for the requested amount, return the order ID, and enforce the payment provider's applicable requirements. Website donation validation starts at ₹10; membership validation remains separate at ₹1,001.
3. In the page, open the gateway's checkout script with that order ID from the donate form's submit handler.
4. Verify the payment on the server via the gateway's webhook before showing any "success" or receipt.
5. Set `PAYMENT_GATEWAY: { enabled:true, provider:"Razorpay" }` in CONFIG — this switches the status badge to Active.
Do not enable it until steps 2–4 truly work.

## 4. Membership administration and certificates on Vercel
The Vercel implementation uses a Node serverless function and Neon PostgreSQL. It does not execute the legacy PHP files. Applicant payment is never assumed successful: an administrator must independently confirm receipt before approving a member or issuing an official certificate.

1. Connect this project/repository to Vercel and select the project root containing `vercel.json`, `package.json`, and `api/`.
2. Create a Neon PostgreSQL database. In its SQL editor, run `vercel-schema.sql` once.
3. In **Vercel → Project → Settings → Environment Variables**, set the following for the deployment environments you use:
   - `DATABASE_URL` — the Neon connection string; keep it private.
   - `ADMIN_EMAIL` — the administrator sign-in email.
   - `ADMIN_PASSWORD_HASH` — a `scrypt$<salt>$<hash>` password hash, not the plain password. Generate it locally with Node:

     ```powershell
     node -e 'const c=require("node:crypto"),r=require("node:readline").createInterface({input:process.stdin,output:process.stdout});r.question("Admin password: ",p=>{const s=c.randomBytes(16),h=c.scryptSync(p,s,64,{N:16384,r:8,p:1}).toString("base64url");console.log("scrypt$"+s.toString("base64url")+"$"+h);r.close()})'
     ```

     Enter a long, unique password locally, then copy only the generated hash into Vercel.
   - `ADMIN_SESSION_SECRET` — a unique random signing key, generated locally with `node -p 'require("node:crypto").randomBytes(32).toString("base64url")'`.
   - Optional display settings: `NGO_NAME`, `FOUNDER_NAME`, `FOUNDER_NAME_GU`, `FOUNDER_LOCATION_GU`.
4. Save the variables and redeploy. Open `https://<your-domain>/admin` to sign in. Existing `/membership-admin.php` links are rewritten to the same Vercel admin page.
5. Test a membership application, its private status link, and certificate verification. Check the applicant flow and admin actions over HTTPS. The admin workflow is: mark payment pending → independently verify payment → approve (assigns the unique member ID) → issue certificate. Only an issued certificate is official.

The admin session uses a signed HttpOnly/Secure/SameSite cookie and CSRF token; failed sign-in attempts are rate-limited. Never put database credentials, password hashes, or signing secrets in HTML or commit them to GitHub. The Vercel admin currently manages membership records and their audit log only. Donation inquiries, volunteer inquiries and contact messages are not saved in this database; their dashboard modules are clearly marked **Not connected**. This is not a payment processor and does not provide multi-admin roles, password reset, or website CMS editing.

Applicants receive a private status link after submitting; anyone with that link can view the application status, so it should not be shared publicly. Before issue, the portal shows a prominent pending-only preview with no membership ID. The issued A4 landscape certificate can be printed or saved as PDF. No signature or seal is fabricated. Public verification reveals certificate/member IDs, name, category and issue date.

### Legacy PHP/MySQL hosting
If deploying on PHP-capable cPanel instead, use `membership-schema.sql`, `membership-config.example.php`, `membership-api.php` and `membership-admin.php`. Configure the private PHP config and database as required by that host, then use `/membership-admin.php`. Do not upload real credentials to GitHub. Do not mix the PHP/MySQL schema with the Vercel/Neon schema.

## 5. Publish
For Vercel, connect the GitHub repository and deploy the project root. Add the Neon and administrator environment variables above before expecting membership submissions or the admin dashboard to work. Vercel serves the static site and runs `api/membership.js`; it does not run `.php` files.

For static-only previews, upload the website and assets to a static host. Membership applications, admin verification and certificate issuance require a configured backend; an unconfigured static site cannot securely provide those features.

## Notes
- Donation and volunteer forms only prepare WhatsApp messages. Membership applications are stored in the configured MySQL database and coordinated via WhatsApp.
- Minimum ₹10 is enforced for donations; minimum ₹1,001 is enforced separately for membership applications.
- Only administration can verify payment, approve members, and issue official membership certificates. The public verification endpoint returns certificate validity and ID, not member personal details.
- Registration / 80G / 12A numbers: add to the footer when available.
