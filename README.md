# Ayush Menat Foundation — Website

Files
- `index.html` — the main website (HTML + CSS + JS, one file)
- `assets/` — logo, founder photo, UPI QR image, favicon
- `membership-api.php` — server-side applications, member status, verification and admin actions
- `membership-admin.php` — authenticated administration interface
- `membership-status.html` — applicant status and certificate/preview portal
- `certificate-verification.html` — public certificate validity lookup
- `membership-schema.sql` — MySQL schema
- `membership-dashboard-migration.sql` — migration for databases created from the earlier membership schema
- `membership-config.example.php` — private database/admin configuration template

Open `index.html` in a browser to preview the static design (internet needed for fonts and GSAP animations). Membership submission, admin verification and official certificate issue work only after deploying the PHP/MySQL backend described below.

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

## 4. Membership administration and certificates
Membership registration, admin approval, unique IDs and official certificates require PHP and MySQL. The application stores applicant details in the configured database. The site does not store or fake payment success: staff must independently confirm payment before approval.

1. Use cPanel with PHP 8.1+ and PDO MySQL, and enable HTTPS. Static-only hosts such as Netlify Drop cannot run this membership backend.
2. In cPanel, create a MySQL database and user, grant the user access, and import `membership-schema.sql`. If you already created the original membership table, import `membership-dashboard-migration.sql` instead to add dashboard log tables and the rejected/suspended states.
3. Copy `membership-config.example.php` to `membership-config.php`. Fill in the database name/user/password and NGO/founder details. Generate an admin password hash with `php -r "echo password_hash('your-long-password', PASSWORD_DEFAULT), PHP_EOL;"` and paste it into the config. Keep `membership-config.php` private; `.htaccess` denies web access to it.
4. Configure both `MEMBERSHIP_ADMIN_EMAIL` and `MEMBERSHIP_ADMIN_PASSWORD_HASH` in the private config. Upload the complete website folder, including `membership-api.php`, `membership-admin.php`, `membership-status.html`, `membership-schema.sql`, `.htaccess`, and `assets/`. Keep the actual `membership-config.php` on the host only; do not share or commit it.
5. Open `/membership-admin.php` over HTTPS. The dashboard contains live statistics and filters for membership records, plus a membership audit log. Admin workflow: set payment pending → independently confirm payment → approve membership (assigns the unique ID) → issue certificate. Only then can the applicant view the official certificate.
6. Applicants receive a private status link after submitting; anyone with that link can view the application status, so applicants should not post or forward it publicly. Before issue, the portal shows a prominent pending-only preview with no membership ID. The issued A4 landscape certificate can be printed; choose “Save as PDF” in the browser print dialog. No signature or seal is fabricated. Certificate number and member ID are generated server-side. The certificate displays a QR code and public verification URL; public verification reveals only certificate/member IDs, name, category and issue date.
7. Protect the admin password, use HTTPS, keep PHP/MySQL updated, and restrict administrator access at the hosting layer if possible. Back up the membership database securely.

The admin password is stored as a password hash in the private PHP config. PHP sessions use HttpOnly/SameSite cookies, CSRF tokens, an idle timeout and HTTPS-only admin sign-in; failed attempts are rate-limited per client IP using a one-way hash. This is a small cPanel workflow, not a payment processor or a substitute for host-level access controls and database backups.

The admin dashboard currently connects only to membership applications, member approvals, certificates and their audit records. Donation inquiries, volunteer inquiries and contact forms still hand off through WhatsApp and are not stored in the database; the dashboard labels those modules **Not connected** rather than showing invented data. Multi-admin roles, password reset, CMS publishing and donation/volunteer/contact management are not implemented in this deployment.

## 5. Publish
For the membership backend, use PHP/MySQL-capable hosting and upload the whole folder. For a static-only preview without backend membership submissions, upload only the static website and assets:
- **Netlify**: drag-and-drop the folder at app.netlify.com/drop
- **Cloudflare Pages / GitHub Pages / Vercel**: connect a repo or upload the folder
- **Shared hosting (cPanel)**: upload into `public_html`, create the database/config above, and enable HTTPS.
Then connect your domain in the host's settings.

## Notes
- Donation and volunteer forms only prepare WhatsApp messages. Membership applications are stored in the configured MySQL database and coordinated via WhatsApp.
- Minimum ₹10 is enforced for donations; minimum ₹1,001 is enforced separately for membership applications.
- Only administration can verify payment, approve members, and issue official membership certificates. The public verification endpoint returns certificate validity and ID, not member personal details.
- Registration / 80G / 12A numbers: add to the footer when available.
