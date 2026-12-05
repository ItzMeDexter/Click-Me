# CLICK ME — GitHub Pages Demo

## Publish the website

1. Download and extract `CLICK_ME_GITHUB_PAGES.zip`.
2. Open GitHub and create a **Public** repository.
3. Upload `index.html` to the repository root (not inside another folder).
4. Open **Settings → Pages**.
5. Under **Build and deployment**, choose **Deploy from a branch**.
6. Select branch **main** and folder **/(root)**, then press **Save**.
7. Wait for GitHub Pages to publish. Open the URL shown on the Pages screen.

Your site address will usually look like:
`https://YOUR-USERNAME.github.io/YOUR-REPOSITORY/`

## Important limitations

- This is a browser-only demo. User accounts, balances, tasks, spin history, and withdrawal requests are stored in that visitor's browser (`localStorage`).
- The website has no shared database or admin dashboard. You cannot see another visitor's account or withdrawal request.
- Tasks are demo tasks; no real advertisement provider verifies them.
- Spin rewards and balances are demo values, not real money.
- Submitting a withdrawal request does not send money or contact a payment provider.
- Clearing browser data or using another browser/device may make saved demo data unavailable.
- Do not collect real payment details or promise real payouts using this demo.

To change demo settings, edit the `CONFIG` object near the top of `index.html`, then commit the change to GitHub.
