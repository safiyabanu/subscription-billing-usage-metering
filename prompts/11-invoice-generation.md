# 11 — Invoice generation, proration and overage

Implement queued invoice generation at the end of a subscription billing cycle.

Calculate the base subscription charge, mid-cycle start proration, plan-change proration, included usage allowance, and overage charge from aggregated usage. Use the subscription's pricing snapshot and plan-change history. Create an invoice and its line items in a database transaction. Prevent duplicate invoices for the same subscription and billing period.

Support a safe force option for demonstration without accidentally advancing the billing period or generating duplicate invoices. Provide the complete job, Artisan command, scheduling, line-item logic, and examples for normal, overage, exact-allowance, mid-cycle, and plan-change scenarios.
