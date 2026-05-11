<?php // index.php — JonesAuto landing page ?>
<!DOCTYPE html>
<html>
<head>
    <title>JonesAuto</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; margin: 0; background: #f0f2f0; }

        header { background: #1a1a2e; color: white; padding: 28px 40px; text-align: center; }
        header h1 { margin: 0 0 6px 0; font-size: 32px; letter-spacing: 1px; }
        header p  { margin: 0; color: #aaa; font-size: 15px; }

        .portals { display: flex; gap: 24px; justify-content: center;
                   padding: 50px 40px; max-width: 960px; margin: 0 auto; flex-wrap: wrap; }

        .portal-card { flex: 1; min-width: 240px; max-width: 280px;
                       background: white; border-radius: 8px;
                       box-shadow: 0 2px 8px rgba(0,0,0,.12);
                       text-decoration: none; color: inherit;
                       display: flex; flex-direction: column;
                       overflow: hidden; transition: transform .15s, box-shadow .15s; }
        .portal-card:hover { transform: translateY(-3px); box-shadow: 0 6px 18px rgba(0,0,0,.18); }

        .portal-card .card-header { padding: 22px 24px 16px; color: white; }
        .portal-card .card-header h2 { margin: 0 0 4px 0; font-size: 18px; }
        .portal-card .card-header p  { margin: 0; font-size: 12px; opacity: .8; }

        .portal-card.buyer   .card-header { background: #2c3e50; }
        .portal-card.sales   .card-header { background: #1a3a4a; }
        .portal-card.mgmt    .card-header { background: #1e3a2a; }

        .portal-card .card-body { padding: 16px 24px 22px; flex: 1; }
        .portal-card .card-body ul { margin: 0; padding: 0 0 0 16px; color: #555; font-size: 13px; line-height: 1.9; }

        .archive-link { text-align: center; padding-bottom: 40px; }
        .archive-link a { color: #888; font-size: 13px; text-decoration: none;
                          border-bottom: 1px dashed #bbb; }
        .archive-link a:hover { color: #333; border-color: #666; }
    </style>
</head>
<body>

<header>
    <h1>Lethbridge JonesAuto</h1>
    <p>Select a portal to get started</p>
</header>

<div class="portals">

    <a class="portal-card buyer" href="buyer_portal.php">
        <div class="card-header">
            <h2>Buyer Portal</h2>
            <p>Purchasing &amp; repairs</p>
        </div>
        <div class="card-body">
            <ul>
                <li>Record auction purchases</li>
                <li>Log &amp; update repairs</li>
                <li>Repair budget tracking</li>
                <li>Book price lookup</li>
            </ul>
        </div>
    </a>

    <a class="portal-card sales" href="salesman_portal.php">
        <div class="card-header">
            <h2>Salesperson Portal</h2>
            <p>Sales &amp; customers</p>
        </div>
        <div class="card-body">
            <ul>
                <li>Browse lot with pricing</li>
                <li>Search &amp; add customers</li>
                <li>Commission calculator</li>
                <li>Record sales &amp; warranties</li>
            </ul>
        </div>
    </a>

    <a class="portal-card mgmt" href="office_portal.php">
        <div class="card-header">
            <h2>Management Portal</h2>
            <p>Finance, HR &amp; reports</p>
        </div>
        <div class="card-body">
            <ul>
                <li>Profit &amp; revenue overview</li>
                <li>Overdue payment alerts</li>
                <li>Employee roster</li>
                <li>All reports in one place</li>
            </ul>
        </div>
    </a>

</div>

<div class="archive-link">
    <a href="archive.php">Direct form &amp; report access &rarr;</a>
</div>

</body>
</html>
