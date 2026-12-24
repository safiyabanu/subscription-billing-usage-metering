
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Merchant Dashboard - Subscription Metering</title>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6fa;
            color: #202938;
        }

        .header {
            background: #172554;
            color: white;
            padding: 18px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h2 {
            margin: 0;
            font-size: 21px;
        }

        .logout {
            background: white;
            color: #172554;
            border: 0;
            padding: 9px 16px;
            border-radius: 6px;
            cursor: pointer;
        }

        .container {
            max-width: 1250px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .welcome {
            margin-bottom: 22px;
        }

        .welcome h1 {
            margin-bottom: 6px;
        }

        .welcome p {
            color: #64748b;
            margin: 5px 0;
        }

        .filter-panel {
            background: white;
            padding: 18px 22px;
            border-radius: 10px;
            margin-bottom: 22px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .filter-panel label {
            display: block;
            font-weight: 600;
            margin-bottom: 9px;
        }

        .filter-panel select {
            width: 100%;
            max-width: 400px;
            padding: 11px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: white;
            font-size: 15px;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
            margin-bottom: 22px;
        }

        .card, .panel {
            background: white;
            padding: 22px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .card p {
            color: #64748b;
            margin: 0 0 12px;
        }

        .card h2 {
            margin: 0;
            font-size: 27px;
        }

        .subtext {
            display: block;
            color: #64748b;
            font-size: 12px;
            margin-top: 8px;
        }

        .panels {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
            margin-bottom: 22px;
        }

        .panel {
            margin-bottom: 22px;
        }

        .panel h3 {
            margin-top: 0;
            margin-bottom: 18px;
        }

        .plan-list {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
        }

        .plan-item {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 15px;
        }

        .plan-item h4 {
            margin: 0 0 10px;
            font-size: 17px;
        }

        .plan-item p {
            color: #64748b;
            margin: 6px 0;
            font-size: 14px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        th, td {
            padding: 12px 8px;
            border-bottom: 1px solid #e5e7eb;
            text-align: left;
        }

        th {
            color: #64748b;
            font-weight: 600;
        }

        .status {
            color: #b45309;
            background: #fef3c7;
            padding: 5px 8px;
            border-radius: 5px;
            font-size: 12px;
        }

        .message {
            color: #64748b;
            padding: 12px 0;
        }

        .error {
            color: #b91c1c;
            margin: 15px 0;
        }

        .chart-container {
            position: relative;
            width: 100%;
            min-height: 280px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        @media (max-width: 850px) {
            .cards, .panels, .plan-list {
                grid-template-columns: 1fr;
            }

            .header {
                padding: 16px;
            }

            .container {
                padding: 0 12px;
            }
        }
    </style>
</head>

<body>

<header class="header">
    <h2>Subscription Metering</h2>

    <form method="POST" action="{{ route('merchant.logout') }}">
        @csrf
        <button class="logout" type="submit">Logout</button>
    </form>
</header>

<main class="container">

    <section class="welcome">
        <h1>Merchant Dashboard</h1>

        <p>
            Welcome, {{ auth('merchant')->user()->name }}
        </p>

        <p id="periodText">Loading dashboard information...</p>
    </section>

    <!-- PLAN SELECTION -->
    <section class="filter-panel">

        <label for="planSelect">Select Plan</label>

        <select id="planSelect">
            <option value="">Loading plans...</option>
        </select>

    </section>

    <!-- SUMMARY CARDS -->
    <section class="cards">

        <div class="card">
            <p>Current Cycle Usage</p>

            <h2 id="cycleUsage">0</h2>

            <span class="subtext" id="cycleAllowance">
                Included allowance: 0 units
            </span>
        </div>

        <div class="card">
            <p>Projected Overage Revenue</p>

            <h2 id="revenue">₹0.00</h2>

            <span class="subtext">
                Estimated for selected plan and current billing cycles
            </span>
        </div>

    </section>

    <!-- SELECTED PLAN DETAILS -->
    <section class="panel">

        <h3 id="planDetailsHeading">Selected Plan Details</h3>

        <div id="activePlans" class="plan-list message">
            Loading plan details...
        </div>

    </section>

    <!-- TOP CUSTOMERS AND CHURN RISK -->
    <section class="panels">

        <div class="panel">

            <h3>Top 5 Customers by Usage This Month</h3>

            <div id="topCustomers" class="message">
                Loading customer usage...
            </div>

        </div>

        <div class="panel">

            <h3>Churn Risk Customers</h3>

            <p class="subtext">
                Customers whose usage dropped more than 50% month-over-month.
            </p>

            <div id="churnCustomers" class="message">
                Loading churn-risk customers...
            </div>

        </div>

    </section>

    <!-- DAILY USAGE TREND -->
    <section class="panel">

        <h3>Daily Usage Trend - Last 30 Days</h3>

        <div class="chart-container">
            <canvas id="dailyTrendChart"></canvas>
        </div>

    </section>

    <p id="errorMessage" class="error"></p>

</main>

<script>

    let dailyTrendChart = null;

    const analyticsUrl = @json(route('merchant.dashboard.analytics'));

    /*
    |--------------------------------------------------------------------------
    | FORMAT HELPERS
    |--------------------------------------------------------------------------
    */

    function formatNumber(value) {

        return Number(value || 0).toLocaleString('en-IN');
    }

    function formatCurrency(value) {

        return Number(value || 0).toLocaleString('en-IN', {
            style: 'currency',
            currency: 'INR'
        });
    }

    function escapeHtml(value) {

        return String(value ?? '').replace(/[&<>"']/g, character => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[character]);
    }

    /*
    |--------------------------------------------------------------------------
    | PLAN DROPDOWN
    |--------------------------------------------------------------------------
    */

    function renderPlanOptions(plans, selectedPlanId) {

        const select = document.getElementById('planSelect');

        let html = `
            <option value="all">All Plans</option>
        `;

        plans.forEach(plan => {

            html += `
                <option value="${escapeHtml(plan.plan_id)}">
                    ${escapeHtml(plan.plan_name)}
                </option>
            `;
        });

        select.innerHTML = html;

        select.value = selectedPlanId === 'all'
            ? 'all'
            : String(selectedPlanId ?? '');
    }

    /*
    |--------------------------------------------------------------------------
    | SELECTED PLAN DETAILS
    |--------------------------------------------------------------------------
    */

    function renderActivePlans(plans, selectedPlanId) {

        const container = document.getElementById('activePlans');
        const heading = document.getElementById('planDetailsHeading');

        if (!plans.length) {

            heading.textContent = 'Plan Details';

            container.innerHTML =
                '<p>No active plans found.</p>';

            return;
        }

        if (selectedPlanId === 'all') {

            heading.textContent = 'All Active Plans';

            let html = '';

            plans.forEach(plan => {

                html += `
                    <div class="plan-item">

                        <h4>${escapeHtml(plan.plan_name)}</h4>

                        <p>
                            Billing:
                            ${escapeHtml(plan.billing_cycle)}
                        </p>

                        <p>
                            Base price:
                            ${formatCurrency(plan.base_price)}
                        </p>

                        <p>
                            Included units:
                            ${formatNumber(plan.included_units)}
                        </p>

                        <p>
                            Overage rate:
                            ${formatCurrency(plan.overage_rate)} per unit
                        </p>

                        <p>
                            Active subscriptions:
                            ${formatNumber(plan.active_subscriptions)}
                        </p>

                    </div>
                `;
            });

            container.innerHTML = html;

            return;
        }

        const selectedPlan = plans.find(
            plan => Number(plan.plan_id) === Number(selectedPlanId)
        );

        if (!selectedPlan) {

            container.innerHTML =
                '<p>No plan details found.</p>';

            return;
        }

        heading.textContent = 'Selected Plan Details';

        container.innerHTML = `
            <div class="plan-item">

                <h4>${escapeHtml(selectedPlan.plan_name)}</h4>

                <p>
                    Billing:
                    ${escapeHtml(selectedPlan.billing_cycle)}
                </p>

                <p>
                    Base price:
                    ${formatCurrency(selectedPlan.base_price)}
                </p>

                <p>
                    Included units:
                    ${formatNumber(selectedPlan.included_units)}
                </p>

                <p>
                    Overage rate:
                    ${formatCurrency(selectedPlan.overage_rate)} per unit
                </p>

                <p>
                    Active subscriptions:
                    ${formatNumber(selectedPlan.active_subscriptions)}
                </p>

            </div>
        `;
    }

    /*
    |--------------------------------------------------------------------------
    | TOP FIVE CUSTOMERS TABLE
    |--------------------------------------------------------------------------
    */

    function renderTopCustomers(customers) {

        const container = document.getElementById('topCustomers');

        if (!customers.length) {

            container.innerHTML =
                '<p>No usage data available for this plan this month.</p>';

            return;
        }

        let html = `
            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Plan</th>
                            <th>Usage</th>
                        </tr>
                    </thead>

                    <tbody>
        `;

        customers.forEach(customer => {

            html += `
                <tr>

                    <td>
                        ${escapeHtml(customer.customer_name)}
                    </td>

                    <td>
                        ${escapeHtml(customer.plan_name)}
                    </td>

                    <td>
                        ${formatNumber(customer.total_usage)}
                    </td>

                </tr>
            `;
        });

        html += `
                    </tbody>

                </table>

            </div>
        `;

        container.innerHTML = html;
    }

    /*
    |--------------------------------------------------------------------------
    | CHURN RISK CUSTOMERS
    |--------------------------------------------------------------------------
    */

    function renderChurnCustomers(customers) {

        const container = document.getElementById('churnCustomers');

        if (!customers.length) {

            container.innerHTML =
                '<p>No churn-risk customers found.</p>';

            return;
        }

        let html = `
            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Previous Usage</th>
                            <th>Current Usage</th>
                            <th>Drop</th>
                        </tr>
                    </thead>

                    <tbody>
        `;

        customers.forEach(customer => {

            html += `
                <tr>

                    <td>
                        ${escapeHtml(customer.customer_name)}
                    </td>

                    <td>
                        ${formatNumber(customer.previous_month_usage)}
                    </td>

                    <td>
                        ${formatNumber(customer.current_month_usage)}
                    </td>

                    <td>
                        <span class="status">
                            ${formatNumber(customer.usage_drop_percentage)}%
                        </span>
                    </td>

                </tr>
            `;
        });

        html += `
                    </tbody>

                </table>

            </div>
        `;

        container.innerHTML = html;
    }

    /*
    |--------------------------------------------------------------------------
    | DAILY USAGE TREND CHART
    |--------------------------------------------------------------------------
    */

    function renderDailyTrend(trend) {

        const labels = trend.map(item => item.date);

        const values = trend.map(item => Number(item.usage));

        if (dailyTrendChart) {
            dailyTrendChart.destroy();
        }

        dailyTrendChart = new Chart(
            document.getElementById('dailyTrendChart'),
            {
                type: 'line',

                data: {
                    labels: labels,

                    datasets: [{
                        label: 'Daily usage units',
                        data: values,
                        borderWidth: 2,
                        tension: 0.3,
                        fill: false
                    }]
                },

                options: {
                    responsive: true,
                    maintainAspectRatio: false,

                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DISPLAY INCLUDED ALLOWANCE
    |--------------------------------------------------------------------------
    |
    | Use the selected plan's included_units from the plans table.
    | Do not use subscription snapshot allowance for this display.
    |
    */

    
function renderSelectedAllowance(plans, selectedPlanId) {

    let totalAllowance = 0;

    if (selectedPlanId === 'all') {

        // Add allowance for every active subscription across all plans.
        totalAllowance = plans.reduce((total, plan) => {

            return total +
                (Number(plan.included_units || 0) *
                 Number(plan.active_subscriptions || 0));

        }, 0);

    } else {

        // Find the selected plan.
        const selectedPlan = plans.find(
            plan => Number(plan.plan_id) === Number(selectedPlanId)
        );

        if (selectedPlan) {

            // Plan allowance multiplied by active subscriptions.
            totalAllowance =
                Number(selectedPlan.included_units || 0) *
                Number(selectedPlan.active_subscriptions || 0);
        }
    }

    document.getElementById('cycleAllowance').textContent =
        `Included allowance: ${formatNumber(totalAllowance)} units`;
}


    /*
    |--------------------------------------------------------------------------
    | LOAD DASHBOARD DATA
    |--------------------------------------------------------------------------
    */

    async function loadDashboard() {

        const selectedPlanId =
            document.getElementById('planSelect').value;

        const url = new URL(
            analyticsUrl,
            window.location.origin
        );

        if (selectedPlanId) {

            url.searchParams.set(
                'plan_id',
                selectedPlanId
            );
        }

        document.getElementById('errorMessage').textContent = '';

        try {

            const response = await fetch(url.toString(), {

                method: 'GET',

                headers: {
                    'Accept': 'application/json'
                },

                credentials: 'same-origin'
            });

            const result = await response.json();

            if (!response.ok) {

                throw new Error(
                    result.message || 'Unable to load dashboard.'
                );
            }

            const data = result.data;

            /*
             * Populate dropdown.
             */

            renderPlanOptions(
                data.active_plans,
                result.selected_plan_id
            );

            /*
             * Display selected plan details.
             */

            renderActivePlans(
                data.active_plans,
                result.selected_plan_id
            );

            /*
             * Summary cards.
             */

            document.getElementById('cycleUsage').textContent =
                formatNumber(data.current_cycle_usage);

            // IMPORTANT:
            // Allowance comes from the selected plan in the plans table.
            renderSelectedAllowance(
                data.active_plans,
                result.selected_plan_id
            );

            document.getElementById('revenue').textContent =
                formatCurrency(data.projected_overage_revenue);

            /*
             * Customer tables.
             */

            renderTopCustomers(
                data.top_5_customers_by_usage
            );

            renderChurnCustomers(
                data.churn_risk_customers
            );

            /*
             * Daily trend chart.
             */

            renderDailyTrend(
                data.daily_usage_trend
            );

            /*
             * Billing month information.
             */

            document.getElementById('periodText').textContent =
                `Current month: ${result.periods.current_month_start} to ${result.periods.current_month_end}`;

        } catch (error) {

            document.getElementById('errorMessage').textContent =
                error.message;

            console.error(error);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PLAN SELECTION CHANGE
    |--------------------------------------------------------------------------
    */

    document.getElementById('planSelect').addEventListener(
        'change',
        loadDashboard
    );

    /*
    |--------------------------------------------------------------------------
    | INITIAL DASHBOARD LOAD
    |--------------------------------------------------------------------------
    */

    loadDashboard();

</script>

</body>
</html>
