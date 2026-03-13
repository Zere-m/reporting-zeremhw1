<?php
require_once 'auth.php'; 

$role = $_SESSION['role'];
$perms = $_SESSION['permissions'];
$username = $_SESSION['username'];

require_once $_SERVER['DOCUMENT_ROOT'] . '/db.php';

try {
    // new comment submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_text'])) {
        if ($role !== 'viewer') { // Viewers can't post comments
            $stmt = $pdo->prepare("INSERT INTO analyst_comments (report_type, comment_text, author) VALUES (?, ?, ?)");
            $stmt->execute([$_POST['report_type'], $_POST['comment_text'], $username]);
        }
    }

    // get all comments to display
    $stmt = $pdo->query("SELECT * FROM analyst_comments ORDER BY created_at DESC");
    $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// helper function to render comments for a specific section
function renderComments($type, $comments, $role) {
    echo "<div class='comments-section'><h4>Analyst Comments</h4>";
    foreach ($comments as $c) {
        if ($c['report_type'] === $type) {
            echo "<div class='comment'><strong>{$c['author']}:</strong> " . htmlspecialchars($c['comment_text']) . " <small>({$c['created_at']})</small></div>";
        }
    }
    // Only show the comment form to Analysts and Admins
    if ($role !== 'viewer') {
        echo "<form method='POST' style='margin-top: 10px;'>
                <input type='hidden' name='report_type' value='$type'>
                <textarea name='comment_text' required placeholder='Add your analysis...' style='width:100%; height: 60px;'></textarea>
                <button type='submit' style='margin-top: 5px; background: #3498db; color: white; border: none; padding: 5px 10px; cursor: pointer;'>Save Comment</button>
              </form>";
    }
    echo "</div>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Analytics Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        body { font-family: sans-serif; background: #f4f7f6; margin: 0; padding: 0; }
        nav { background: #2c3e50; color: white; padding: 15px 20px; display: flex; justify-content: space-between; }
        nav a { color: white; text-decoration: none; padding: 8px 15px; background: #e74c3c; border-radius: 4px; margin-left: 10px; }
        .container { padding: 20px; max-width: 1200px; margin: auto; }
        .card { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .chart-container { position: relative; height: 300px; width: 100%; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; font-size: 0.9em; }
        th, td { padding: 8px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #f8f9fa; }
        .table-wrapper { overflow-y: auto; max-height: 250px; margin-bottom: 20px; }
        .comments-section { background: #eef2f5; padding: 15px; border-radius: 5px; }
        .comment { border-bottom: 1px solid #ddd; padding-bottom: 5px; margin-bottom: 5px; }
        .btn-export { background: #27ae60; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px; display: inline-block; margin-bottom: 20px;}
    </style>
</head>
<body>

    <nav>
        <h2>Dashboard - Role: <?php echo ucfirst($role); ?></h2>
        <div>
            <?php if ($role === 'super_admin'): ?>
                <a href="manage_users.php" style="background: #3498db;">Manage Users</a>
            <?php endif; ?>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container" id="report-content">
        <h1>Analytics Overview</h1>
        

        <a href="#" class="btn-export" id="exportBtn">Export to PDF</a>
        <?php if ($perms === 'all' || $perms === 'performance'): ?>
        <div class="card">
            <h3>🚀 Performance Report</h3>
            <div class="chart-container"><canvas id="perfChart"></canvas></div>
            <div class="table-wrapper">
                <table id="perfTable"><thead><tr><th>ID</th><th>Metric</th><th>Vitals/Data</th><th>Time</th></tr></thead><tbody></tbody></table>
            </div>
            <?php renderComments('performance', $comments, $role); ?>
        </div>
        <?php endif; ?>

        <?php if ($perms === 'all' || $perms === 'behavior'): ?>
        <div class="card">
            <h3>🖱️ Behavior Report</h3>
            <div class="chart-container"><canvas id="behavChart"></canvas></div>
            <div class="table-wrapper">
                <table id="behavTable"><thead><tr><th>ID</th><th>Metric</th><th>Event Info</th><th>Time</th></tr></thead><tbody></tbody></table>
            </div>
            <?php renderComments('behavior', $comments, $role); ?>
        </div>
        <?php endif; ?>

        <?php if ($perms === 'all'): ?>
        <div class="card">
            <h3>💻 System & Visitor Report</h3>
            <div class="chart-container"><canvas id="sysChart"></canvas></div>
            <div class="table-wrapper">
                <table id="sysTable"><thead><tr><th>ID</th><th>Metric</th><th>Navigator Info</th><th>Time</th></tr></thead><tbody></tbody></table>
            </div>
            <?php renderComments('system', $comments, $role); ?>
        </div>
        <?php endif; ?>

    </div>
<script>
        const API_URL = 'https://collector.zeremhw1.site/api/metrics/index.php';

        async function initDashboard() {
            try {
                const response = await fetch(API_URL);
                const rawData = await response.json();
                
                //parse jsonb columns
                // parse possible jsonb coming in as strings,back into usable objects
                const data = rawData.map(row => {
                    const parsedRow = { ...row };
                    try { parsedRow.metric_data = typeof row.metric_data === 'string' ? JSON.parse(row.metric_data) : row.metric_data; } catch(e){}
                    try { parsedRow.event_properties = typeof row.event_properties === 'string' ? JSON.parse(row.event_properties) : row.event_properties; } catch(e){}
                    try { parsedRow.navigator_info = typeof row.navigator_info === 'string' ? JSON.parse(row.navigator_info) : row.navigator_info; } catch(e){}
                    return parsedRow;
                });

                console.log("PARSED DATA:", data);

                const perfData = data.filter(d => d.metric_name && d.metric_name.toLowerCase().includes('load'));
                const loadTimes = [];
                const loadLabels = [];
                
                perfData.slice(0, 15).forEach(d => { 
                    // looking for the actual time in milliseconds inside the JSON
                    let val = 0;
                    if (typeof d.metric_data === 'number') val = d.metric_data;
                    else if (d.metric_data && typeof d.metric_data.value === 'number') val = d.metric_data.value;
                    else if (d.metric_data && typeof d.metric_data.duration === 'number') val = d.metric_data.duration;
                    
                    if (val > 0) {
                        loadTimes.push(val);
                        loadLabels.push('Session ' + d.session_id.substring(0, 4));
                    }
                });

                if (document.getElementById('perfChart') && loadTimes.length > 0) {
                    new Chart(document.getElementById('perfChart'), {
                        type: 'line',
                        data: {
                            labels: loadLabels,
                            datasets: [{
                                label: 'Load Time (ms)',
                                data: loadTimes,
                                borderColor: '#3498db',
                                backgroundColor: 'rgba(52, 152, 219, 0.2)',
                                fill: true, tension: 0.3
                            }]
                        },
                        options: { responsive: true, maintainAspectRatio: false }
                    });
                } else if (document.getElementById('perfChart')) {
                    renderBasicCountChart('perfChart', perfData, 'bar', '#3498db'); 
                }

                // PIE CHART 
                const behavData = data.filter(d => d.metric_name && !d.metric_name.toLowerCase().includes('load') && !d.metric_name.toLowerCase().includes('system'));
                const behavCounts = {};
                
                behavData.forEach(d => {
                    // Check if there is a specific event type, if not, use the metric name
                    let label = d.metric_name;
                    if (d.event_properties && d.event_properties.type) {
                        label = d.event_properties.type; 
                    }
                    behavCounts[label] = (behavCounts[label] || 0) + 1;
                });

                if (document.getElementById('behavChart')) {
                    new Chart(document.getElementById('behavChart'), {
                        type: 'pie',
                        data: {
                            labels: Object.keys(behavCounts),
                            datasets: [{
                                label: 'User Actions',
                                data: Object.values(behavCounts),
                                backgroundColor: ['#e74c3c', '#f1c40f', '#2ecc71', '#9b59b6', '#e67e22', '#34495e']
                            }]
                        },
                        options: { responsive: true, maintainAspectRatio: false }
                    });
                }

                // Systerm chart
                const sysData = data.filter(d => d.navigator_info !== null);
                const browserCounts = { Chrome: 0, Firefox: 0, Safari: 0, Edge: 0, Other: 0 };
                const countedSessions = new Set(); // Prevent counting the same user 50 times
                
                sysData.forEach(d => {
                    if (!countedSessions.has(d.session_id) && d.navigator_info && d.navigator_info.userAgent) {
                        countedSessions.add(d.session_id);
                        let ua = d.navigator_info.userAgent.toLowerCase();
                        if (ua.includes('edge') || ua.includes('edg/')) browserCounts.Edge++;
                        else if (ua.includes('chrome')) browserCounts.Chrome++;
                        else if (ua.includes('firefox')) browserCounts.Firefox++;
                        else if (ua.includes('safari')) browserCounts.Safari++;
                        else browserCounts.Other++;
                    }
                });

                if (document.getElementById('sysChart')) {
                    const finalLabels = [];
                    const finalData = [];
                    Object.keys(browserCounts).forEach(k => {
                        if (browserCounts[k] > 0) {
                            finalLabels.push(k);
                            finalData.push(browserCounts[k]);
                        }
                    });

                    new Chart(document.getElementById('sysChart'), {
                        type: 'doughnut',
                        data: {
                            labels: finalLabels.length > 0 ? finalLabels : ['No Browser Data'],
                            datasets: [{
                                data: finalData.length > 0 ? finalData : [1],
                                backgroundColor: ['#3498db', '#e67e22', '#2ecc71', '#9b59b6', '#95a5a6']
                            }]
                        },
                        options: { responsive: true, maintainAspectRatio: false }
                    });
                }

                if (document.getElementById('perfTable')) renderTable('perfTable', perfData, 'metric_data');
                if (document.getElementById('behavTable')) renderTable('behavTable', behavData, 'event_properties');
                if (document.getElementById('sysTable')) renderTable('sysTable', sysData, 'navigator_info');

            } catch (error) {
                console.error("Fetch error:", error);
            }
        }

        function formatCell(cellData) {
            if (!cellData) return '-';
            if (typeof cellData === 'object') return JSON.stringify(cellData).substring(0, 50) + '...';
            return String(cellData).substring(0, 50);
        }

        function renderTable(tableId, data, dataColumn) {
            const tbody = document.querySelector(`#${tableId} tbody`);
            if(!tbody) return;
            tbody.innerHTML = ''; 
            data.slice(0, 15).forEach(row => { // Show last 15 rows
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${row.id}</td>
                    <td>${row.metric_name}</td>
                    <td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title='${JSON.stringify(row[dataColumn])}'>
                        ${formatCell(row[dataColumn])}
                    </td>
                    <td>${new Date(row.created_at).toLocaleString()}</td>
                `;
                tbody.appendChild(tr);
            });
        }

        function renderBasicCountChart(canvasId, data, type, colorOption) {
            const counts = {};
            data.forEach(r => counts[r.metric_name] = (counts[r.metric_name] || 0) + 1);
            new Chart(document.getElementById(canvasId), { type: type, data: { labels: Object.keys(counts), datasets: [{ label: 'Count', data: Object.values(counts), backgroundColor: colorOption }] }, options: { responsive: true, maintainAspectRatio: false }});
        }

        document.getElementById('exportBtn').addEventListener('click', function(e) {
            e.preventDefault(); 
            const reportElement = document.getElementById('report-content');
            const opt = { margin: 0.5, filename: 'Analytics_Report.pdf', image: { type: 'jpeg', quality: 0.98 }, html2canvas: { scale: 2 }, jsPDF: { unit: 'in', format: 'letter', orientation: 'portrait' } };
            html2pdf().set(opt).from(reportElement).save();
        });

        window.onload = initDashboard;
    </script>

</body>
</html>
