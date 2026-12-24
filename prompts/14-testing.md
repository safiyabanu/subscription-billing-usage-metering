# 14 — Automated tests

Create Laravel feature tests for usage aggregation and invoice billing.

Cover aggregation totals, event counts, rerunning aggregation without duplicate totals, base subscription billing, overage billing, exact included allowance, mid-cycle subscription start proration, plan-change proration, duplicate invoice prevention, and force invoice generation without advancing the billing period.

Use the actual migrations and job implementation I provide. Make the tests compatible with the project's database setup and avoid assuming columns that do not exist. Also fix the default homepage test if the home route redirects to merchant login. Give complete test files and exact commands to run them. Do not claim tests pass unless the output confirms it.
