# CLICK ME (GitHub Pages version)

## Upload
1. Create a public GitHub repository.
2. Upload `index.html` (extract the ZIP first).
3. Settings → Pages → Branch `main` / root → Save. Site opens at https://USERNAME.github.io/REPO/

## Edit ads, tasks, rates (no admin account)
Open `index.html` → edit the CONFIG block at the top → Commit. Everyone sees the change.
- `contact.whatsapp` : your WhatsApp number (e.g. 94771234567)
- `settings.min` : minimum withdrawal in USD (100)
- `settings.rate` : USD → LKR rate
- `tasks` : add/edit tasks and their ad (video / iframe / html)

## Withdrawals
Methods: Bank Transfer (USD or LKR) and PayPal (USD, needs PayPal email).
User submits -> gets a code (CM-XXXXXX) -> taps "Send via WhatsApp" to send payment details to you.
With `autoApprove:true` the status turns to Approved automatically after `reviewHours` (22). You then pay the user by PayPal/bank.
To stop a suspicious request before approval, add its code to CONFIG.withdrawals.rejected (amount is refunded automatically).
You can also add codes to `approved` / `completed` manually.

## Limits
Data is stored per browser (localStorage); rewards are timer-based, not provider-verified. Not suitable for real money at scale.
