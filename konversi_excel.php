<?php
session_start();

// Handle Export to Excel
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    if (isset($_SESSION['uniqueData'])) {
        $uniqueData = $_SESSION['uniqueData'];
        
        header("Content-Type: application/vnd.ms-excel");
        header("Content-Disposition: attachment; filename=\"export_versions.xls\"");
        header("Pragma: no-cache");
        header("Expires: 0");

        echo "<table border='1'>";
        echo "<tr>";
        echo "<th style='background-color:#f2f2f2;'>No</th>";
        echo "<th style='background-color:#f2f2f2;'>Model Name</th>";
        echo "<th style='background-color:#f2f2f2;'>Ap Version</th>";
        echo "<th style='background-color:#f2f2f2;'>Cp Version</th>";
        echo "<th style='background-color:#f2f2f2;'>Csc Version</th>";
        echo "<th style='background-color:#f2f2f2;'>Type</th>";
        echo "</tr>";
        
        $no = 1;
        foreach ($uniqueData as $row) {
            echo "<tr>";
            echo "<td>" . $no++ . "</td>";
            echo "<td>" . htmlspecialchars(isset($row['Model']) ? $row['Model'] : '') . "</td>";
            echo "<td>" . htmlspecialchars($row['Ap_Version']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Cp_Version']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Csc_Version']) . "</td>";
            echo "<td>" . htmlspecialchars(isset($row['Type']) ? $row['Type'] : '') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        exit;
    }
}

// Handle Reset Wizard
if (isset($_GET['reset'])) {
    unset($_SESSION['uniqueData']);
    header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
    exit;
}

$step = 1;
$uniqueData = [];

// Handle File Upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['csv_file'])) {
    if ($_FILES['csv_file']['error'] == UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['csv_file']['tmp_name'];
        
        $handle = fopen($fileTmpPath, "r");
        if ($handle !== FALSE) {
            // Deteksi Delimiter (bisa koma atau titik koma)
            $firstLine = fgets($handle);
            $delimiter = strpos($firstLine, ';') !== false ? ';' : ',';
            rewind($handle);
            
            // Baca baris pertama (hapus BOM jika ada)
            $firstLine = trim(fgets($handle));
            $firstLine = preg_replace("/^\xEF\xBB\xBF/", '', $firstLine);
            $headers = str_getcsv($firstLine, $delimiter);
            
            $headers = array_map('trim', $headers);
            $modelIndex = array_search('Model Name', $headers);
            if ($modelIndex === false) {
                $modelIndex = array_search('Model', $headers);
            }
            $apIndex = array_search('Ap Version', $headers);
            $cpIndex = array_search('Cp Version', $headers);
            $cscIndex = array_search('Csc Version', $headers);
            $typeIndex = array_search('Type', $headers);
            
            if ($apIndex !== false && $cscIndex !== false) {
                while (($line = fgets($handle)) !== FALSE) {
                    $line = trim($line);
                    if (empty($line)) continue;
                    
                    $data = str_getcsv($line, $delimiter);
                    
                    $model = ($modelIndex !== false && isset($data[$modelIndex])) ? trim($data[$modelIndex]) : '';
                    $ap = isset($data[$apIndex]) ? trim($data[$apIndex]) : '';
                    $cp = isset($data[$cpIndex]) ? trim($data[$cpIndex]) : '';
                    $csc = isset($data[$cscIndex]) ? trim($data[$cscIndex]) : '';
                    $type = ($typeIndex !== false && isset($data[$typeIndex])) ? trim($data[$typeIndex]) : '';
                    
                    // Filter CSC untuk OLM, OXM, atau OXT
                    $validCsc = false;
                    $upperCsc = strtoupper($csc);
                    if (strpos($upperCsc, 'OLM') !== false || strpos($upperCsc, 'OXM') !== false || strpos($upperCsc, 'OXT') !== false) {
                        $validCsc = true;
                    }
                    
                    // Filter Model Name untuk SEA atau EUR
                    $validModel = false;
                    $upperModel = strtoupper($model);
                    if (strpos($upperModel, 'SEA') !== false || strpos($upperModel, 'EUR') !== false) {
                        $validModel = true;
                    }
                    
                    if ($ap !== '' && $validCsc && $validModel && !isset($uniqueData[$ap])) {
                        $uniqueData[$ap] = [
                            'Model'       => $model,
                            'Ap_Version'  => $ap,
                            'Cp_Version'  => $cp,
                            'Csc_Version' => $csc,
                            'Type'        => $type
                        ];
                    }
                }
                
                $_SESSION['uniqueData'] = $uniqueData;
                $step = 2; // Berpindah ke tahap preview
            } else {
                $error = "Waduh, CSV-nya kurang lengkap nih. Pastikan ada 'Ap Version' dan 'Csc Version' ya! Yang ketemu: " . implode(", ", $headers);
            }
            fclose($handle);
        } else {
            $error = "Oops, server gagal ngebaca file kamu.";
        }
    } else {
        $error = "Yah, ada error saat upload file. Kode Error: " . $_FILES['csv_file']['error'];
    }
} else if (isset($_SESSION['uniqueData'])) {
    $uniqueData = $_SESSION['uniqueData'];
    $step = 2;
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSV to Excel Converter 🚀</title>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --black: #0a0a0a;
            --white: #ffffff;
            --yellow: #FFE03D;
            --cyan: #00E5FF;
            --pink: #FF3CAC;
            --green: #00FF85;
            --bg: #F5F0E8;
            --border: 3px solid var(--black);
            --shadow: 5px 5px 0px var(--black);
            --shadow-lg: 8px 8px 0px var(--black);
            --shadow-hover: 3px 3px 0px var(--black);
        }

        body {
            font-family: 'Space Grotesk', sans-serif;
            background-color: var(--bg);
            background-image:
                radial-gradient(circle, #c0b8aa 1px, transparent 1px);
            background-size: 24px 24px;
            color: var(--black);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
        }

        /* ─── Header ─── */
        .header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .header h1 {
            font-size: clamp(2rem, 5vw, 3rem);
            font-weight: 800;
            letter-spacing: -1px;
            background-color: var(--yellow);
            border: var(--border);
            box-shadow: var(--shadow-lg);
            display: inline-block;
            padding: 0.4rem 1.2rem;
            transform: rotate(-1.5deg);
        }
        .header p {
            margin-top: 1rem;
            font-size: 1rem;
            font-weight: 500;
            color: #444;
        }

        /* ─── Stepper ─── */
        .stepper {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .step-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 700;
            font-size: 0.9rem;
            color: #888;
        }
        .step-item.active { color: var(--black); }
        .step-num {
            width: 36px;
            height: 36px;
            border: 3px solid #888;
            border-radius: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            background: var(--white);
        }
        .step-item.active .step-num {
            background: var(--yellow);
            border-color: var(--black);
            box-shadow: 3px 3px 0 var(--black);
        }
        .step-arrow { color: #bbb; font-size: 1.2rem; font-weight: 800; }

        /* ─── Card ─── */
        .card {
            width: 100%;
            max-width: 900px;
            background: var(--white);
            border: var(--border);
            box-shadow: var(--shadow-lg);
        }

        /* ─── Upload Form ─── */
        .upload-area {
            padding: 3rem 2rem;
        }
        .error-box {
            background: var(--pink);
            color: var(--white);
            border: var(--border);
            box-shadow: var(--shadow);
            padding: 1rem 1.2rem;
            margin-bottom: 1.5rem;
            font-weight: 700;
            display: flex;
            align-items: flex-start;
            gap: 0.6rem;
        }
        .drop-zone-wrap {
            position: relative;
        }
        .drop-zone-deco {
            position: absolute;
            inset: 0;
            background: var(--yellow);
            transform: translate(6px, 6px);
            z-index: 0;
        }
        .drop-zone {
            position: relative;
            z-index: 1;
            border: 3px dashed var(--black);
            background: #fafafa;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 3.5rem 2rem;
            text-align: center;
            transition: background 0.15s;
        }
        .drop-zone:hover { background: var(--yellow); }
        .drop-zone .icon { font-size: 4rem; margin-bottom: 1rem; }
        .drop-zone .label {
            font-size: 1.15rem;
            font-weight: 700;
        }
        .drop-zone .label span { text-decoration: underline; text-underline-offset: 3px; }
        .drop-zone .hint {
            font-size: 0.82rem;
            font-weight: 500;
            color: #666;
            margin-top: 0.4rem;
        }
        .file-chosen {
            margin-top: 1rem;
            font-weight: 800;
            color: var(--black);
            font-size: 0.95rem;
            min-height: 1.5rem;
        }
        .btn-submit {
            margin-top: 2.5rem;
            display: flex;
            justify-content: center;
        }

        /* ─── Buttons ─── */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.8rem;
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1rem;
            font-weight: 800;
            border: var(--border);
            cursor: pointer;
            text-decoration: none;
            transition: box-shadow 0.1s, transform 0.1s;
            box-shadow: var(--shadow);
        }
        .btn:hover {
            box-shadow: var(--shadow-hover);
            transform: translate(2px, 2px);
        }
        .btn:active {
            box-shadow: none;
            transform: translate(5px, 5px);
        }
        .btn-primary { background: var(--yellow); color: var(--black); }
        .btn-danger   { background: var(--pink);   color: var(--white); }
        .btn-secondary { background: var(--white);  color: var(--black); }

        /* ─── Result Header ─── */
        .result-header {
            padding: 1.5rem 2rem;
            border-bottom: var(--border);
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            background: var(--cyan);
        }
        .result-header h2 {
            font-size: 1.8rem;
            font-weight: 800;
            letter-spacing: -0.5px;
        }
        .result-header p { font-weight: 500; font-size: 0.9rem; }
        .action-btns { display: flex; gap: 0.75rem; flex-wrap: wrap; }

        /* ─── Table ─── */
        .table-wrap {
            overflow-x: auto;
            max-height: 480px;
            overflow-y: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        thead {
            position: sticky;
            top: 0;
            z-index: 10;
        }
        thead th {
            padding: 0.85rem 1.2rem;
            background: var(--black);
            color: var(--yellow);
            font-weight: 800;
            font-size: 0.82rem;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            border-right: 2px solid #333;
        }
        thead th:last-child { border-right: none; }
        tbody tr {
            border-bottom: 2px solid var(--black);
            transition: background 0.1s;
        }
        tbody tr:last-child { border-bottom: none; }
        tbody tr:hover { background: var(--yellow); }
        tbody td {
            padding: 0.8rem 1.2rem;
            font-size: 0.9rem;
            font-weight: 500;
            border-right: 2px solid #eee;
        }
        tbody td:last-child { border-right: none; }
        .td-no { font-weight: 800; color: #aaa; width: 3rem; }
        .td-model { font-weight: 700; }

        .badge {
            display: inline-block;
            padding: 0.2rem 0.6rem;
            font-size: 0.78rem;
            font-weight: 800;
            border: 2px solid var(--black);
            background: var(--cyan);
            box-shadow: 2px 2px 0 var(--black);
        }
        tr:hover .badge { background: var(--black); color: var(--cyan); }

        .text-muted { color: #bbb; font-style: italic; font-size: 0.82rem; }

        .empty-state {
            padding: 5rem 2rem;
            text-align: center;
        }
        .empty-state .icon { font-size: 3.5rem; }
        .empty-state p { margin-top: 1rem; font-weight: 600; color: #777; }

        /* ─── Footer Bar ─── */
        .result-footer {
            padding: 1rem 2rem;
            border-top: var(--border);
            background: var(--green);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .result-footer .count {
            font-weight: 800;
            font-size: 1rem;
        }
        .result-footer .count span {
            font-size: 1.6rem;
            font-weight: 800;
            border-bottom: 3px solid var(--black);
        }
        .scroll-hint {
            font-size: 0.75rem;
            font-weight: 700;
            background: var(--white);
            border: 2px solid var(--black);
            padding: 0.2rem 0.6rem;
            box-shadow: 2px 2px 0 var(--black);
        }
    </style>
</head>
<body>

    <!-- Header -->
    <div class="header">
        <h1>CSV ➜ Excel Converter 🚀</h1>
        <p>Buang duplikat &amp; filter versi spesifik — nggak pake ribet.</p>
    </div>

    <!-- Stepper -->
    <div class="stepper">
        <div class="step-item <?= $step == 1 ? 'active' : '' ?>">
            <span class="step-num">1</span>
            <span>Pilih File</span>
        </div>
        <span class="step-arrow">→</span>
        <div class="step-item <?= $step == 2 ? 'active' : '' ?>">
            <span class="step-num">2</span>
            <span>Lihat Hasil</span>
        </div>
    </div>

    <!-- Main Card -->
    <div class="card">
        <?php if ($step == 1): ?>

            <!-- Upload UI -->
            <form method="POST" enctype="multipart/form-data" class="upload-area">

                <?php if(isset($error)): ?>
                    <div class="error-box">
                        <span>😵</span>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                <?php endif; ?>

                <div class="drop-zone-wrap">
                    <div class="drop-zone-deco"></div>
                    <label for="csv-upload" class="drop-zone">
                        <div class="icon">📁</div>
                        <p class="label"><span>Klik di sini</span> atau drag file kamu</p>
                        <p class="hint">Pastiin formatnya .csv ya!</p>
                        <div id="file-chosen" class="file-chosen"></div>
                        <input
                            id="csv-upload"
                            name="csv_file"
                            type="file"
                            accept=".csv"
                            style="display:none"
                            required
                            onchange="document.getElementById('file-chosen').innerHTML = '✅ ' + this.files[0].name"
                        />
                    </label>
                </div>

                <div class="btn-submit">
                    <button type="submit" class="btn btn-primary">
                        Gas Proses! 🚀
                    </button>
                </div>
            </form>

        <?php else: ?>

            <!-- Result Header -->
            <div class="result-header">
                <div>
                    <h2>Tadaa! Ini hasilnya 🎉</h2>
                    <p>Udah beres disaring nih, tinggal didownload buat dipakai.</p>
                </div>
                <div class="action-btns">
                    <a href="?reset=1" class="btn btn-secondary">← Ngulang Lagi</a>
                    <a href="?export=excel" class="btn btn-danger">Download Excel 📊</a>
                </div>
            </div>

            <!-- Table -->
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Model Name</th>
                            <th>Ap Version</th>
                            <th>Cp Version</th>
                            <th>Csc Version</th>
                            <th>Type</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($uniqueData)): ?>
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state">
                                        <div class="icon">👻</div>
                                        <p>Kosong melompong! Nggak ada data yang sesuai filter nih.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($uniqueData as $row): ?>
                                <tr>
                                    <td class="td-no"><?= $no++ ?></td>
                                    <td class="td-model">
                                        <?= htmlspecialchars(isset($row['Model']) && $row['Model'] !== '' ? $row['Model'] : '-') ?>
                                    </td>
                                    <td>
                                        <span class="badge"><?= htmlspecialchars($row['Ap_Version']) ?></span>
                                    </td>
                                    <td>
                                        <?php if ($row['Cp_Version']): ?>
                                            <?= htmlspecialchars($row['Cp_Version']) ?>
                                        <?php else: ?>
                                            <span class="text-muted">Kosong</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($row['Csc_Version']) ?></td>
                                    <td><?= htmlspecialchars(isset($row['Type']) ? $row['Type'] : '') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Footer -->
            <div class="result-footer">
                <span class="count">Dapet <span><?= count($uniqueData) ?></span> entri unik nih 🍕</span>
                <span class="scroll-hint">Scroll buat liat yang lain ↓</span>
            </div>

        <?php endif; ?>
    </div>

</body>
</html>
