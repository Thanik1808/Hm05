<?php
function splitThaiName($fullName)
{
    $prefixes = [
        "นางสาว","เด็กชาย","เด็กหญิง","หม่อมหลวง","หม่อมราชวงศ์","หม่อมเจ้า",
        "ผู้ช่วยศาสตราจารย์","รองศาสตราจารย์","ศาสตราจารย์",
        "พลเอก","พลโท","พลตรี","พันเอก","พันโท","พันตรี",
        "ร้อยเอก","ร้อยโท","ร้อยตรี",
        "นาย","นาง","พระ","ม.ล.","ม.ร.ว.","ม.จ.",
        "น.ส.","ด.ช.","ด.ญ.","ร.ต.ต.","ด.ต.","มรว.","ผศ.","รศ.","ศ.","ดร."
    ];

    $result = ["prefix" => "", "firstname" => "", "lastname" => ""];

    $fullName = trim(preg_replace('/\s+/', ' ', $fullName));
    if ($fullName === '') return null;

    // Sort by length descending to match longest prefix first
    usort($prefixes, function ($a, $b) {
        return mb_strlen($b, 'UTF-8') - mb_strlen($a, 'UTF-8');
    });

    foreach ($prefixes as $p) {
        $len = mb_strlen($p, 'UTF-8');
        if (mb_substr($fullName, 0, $len, 'UTF-8') === $p) {
            $result['prefix'] = $p;
            $fullName = ltrim(mb_substr($fullName, $len, null, 'UTF-8'));
            break;
        }
    }

    $parts = explode(' ', $fullName);
    $result['firstname'] = $parts[0] ?? '';
    $result['lastname'] = isset($parts[1]) ? implode(' ', array_slice($parts, 1)) : '';

    return $result;
}

// Handle bulk (multi-line) POST
$bulkResults = [];
$singleData = ["prefix" => "", "firstname" => "", "lastname" => ""];
$activeTab = isset($_POST['tab']) ? $_POST['tab'] : 'bulk';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($activeTab === 'single' && isset($_POST['fullname'])) {
        $r = splitThaiName($_POST['fullname']);
        if ($r) $singleData = $r;
    } elseif ($activeTab === 'bulk' && isset($_POST['bulknames'])) {
        $lines = explode("\n", $_POST['bulknames']);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') continue;
            $r = splitThaiName($line);
            if ($r) $bulkResults[] = array_merge(['original' => $line], $r);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Thai Name Splitter Tool - เครื่องมือแยกชื่อ-นามสกุล</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            brand: {
              light: '#f0f7ff',
              DEFAULT: '#3b82f6',
              dark: '#1e40af',
            }
          }
        }
      }
    }
</script>
<style>
    body {
      background-color: #f8fafc;
      font-family: 'Inter', 'Sarabun', sans-serif;
    }
    .transition-all-200 { transition: all 0.2s ease-in-out; }
    .tab-active {
      border-bottom: 3px solid #3b82f6;
      color: #1e40af;
      font-weight: 600;
    }
</style>
</head>
<body class="min-h-screen flex flex-col">

<!-- Header -->
<header class="bg-white border-b border-slate-200 py-4 shadow-sm">
  <div class="max-w-5xl mx-auto px-4 flex items-center justify-between">
    <div class="flex items-center space-x-2">
      <div class="bg-blue-500 p-2 rounded-lg">
        <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"/>
        </svg>
      </div>
      <h1 class="text-xl font-bold text-slate-800">Thai Name Splitter</h1>
    </div>
    <nav class="hidden md:block">
      <span class="text-slate-500 text-sm italic">เครื่องมือแยกคำนำหน้า ชื่อ และนามสกุล</span>
    </nav>
  </div>
</header>

<!-- Main -->
<main class="flex-grow container mx-auto max-w-5xl px-4 py-8 md:py-12">

  <!-- Tab Switcher -->
  <div class="flex border-b border-slate-200 mb-8">
    <a href="?tab=bulk"
       class="px-6 py-3 text-sm cursor-pointer <?= ($activeTab !== 'single') ? 'tab-active' : 'text-slate-500 hover:text-slate-700' ?>">
      📋 แบบหลายรายการ
    </a>
  </div>

  <?php if ($activeTab === 'single'): ?>
  <!-- ======== SINGLE MODE ======== -->
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

    <!-- Input -->
    <section class="bg-white p-6 rounded-xl shadow-sm border border-slate-100">
      <h2 class="text-lg font-semibold text-slate-800 mb-4">👤 กรอกชื่อ-นามสกุล</h2>
      <div class="mb-4 text-sm text-slate-600 bg-blue-50 p-3 rounded-lg border border-blue-100">
        กรอกชื่อเต็มพร้อมคำนำหน้า เช่น <strong>นายสมชาย ใจดี</strong>
      </div>
      <form method="post">
        <input type="hidden" name="tab" value="single"/>
        <div class="mb-4">
          <label class="block text-sm font-medium text-slate-700 mb-1">ชื่อ-นามสกุล เต็ม:</label>
          <input type="text" name="fullname"
                 placeholder="เช่น นายสมชาย ใจดี"
                 value="<?= htmlspecialchars($_POST['fullname'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                 class="block w-full rounded-md border-slate-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"/>
        </div>
        <button type="submit"
                class="w-full bg-blue-500 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg transition-all-200 shadow-md">
          แยกข้อมูล
        </button>
      </form>
    </section>

    <!-- Result -->
    <section class="bg-white p-6 rounded-xl shadow-sm border border-slate-100">
      <h2 class="text-lg font-semibold text-slate-800 mb-4">✅ ผลลัพธ์</h2>
      <div class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-slate-500 mb-1">คำนำหน้า</label>
          <input type="text" readonly
                 value="<?= htmlspecialchars($singleData['prefix'], ENT_QUOTES, 'UTF-8') ?>"
                 class="block w-full rounded-md bg-slate-50 border-slate-200 text-slate-800 sm:text-sm"/>
        </div>
        <div>
          <label class="block text-sm font-medium text-slate-500 mb-1">ชื่อ</label>
          <input type="text" readonly
                 value="<?= htmlspecialchars($singleData['firstname'], ENT_QUOTES, 'UTF-8') ?>"
                 class="block w-full rounded-md bg-slate-50 border-slate-200 text-slate-800 sm:text-sm"/>
        </div>
        <div>
          <label class="block text-sm font-medium text-slate-500 mb-1">นามสกุล</label>
          <input type="text" readonly
                 value="<?= htmlspecialchars($singleData['lastname'], ENT_QUOTES, 'UTF-8') ?>"
                 class="block w-full rounded-md bg-slate-50 border-slate-200 text-slate-800 sm:text-sm"/>
        </div>
      </div>
    </section>

  </div>

  <?php else: ?>
  <!-- ======== BULK MODE ======== -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

    <!-- Input -->
    <section class="lg:col-span-1">
      <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-100">
        <h2 class="text-lg font-semibold text-slate-800 mb-4">📝 ข้อมูลที่ต้องการแยก</h2>
        <div class="mb-4 text-sm text-slate-600 bg-blue-50 p-3 rounded-lg border border-blue-100">
          <p class="font-medium mb-1">วิธีใช้งาน:</p>
          <ul class="list-disc list-inside space-y-1">
            <li>ใส่ชื่อเต็ม (เช่น นายสมชาย รักดี)</li>
            <li>รองรับหลายบรรทัด</li>
            <li>ระบบจะแยกคำนำหน้า ชื่อ และนามสกุล</li>
          </ul>
        </div>
        <form method="post">
          <input type="hidden" name="tab" value="bulk"/>
          <div class="mb-4">
            <label class="block text-sm font-medium text-slate-700 mb-1">ชื่อ-นามสกุล เต็ม:</label>
            <textarea name="bulknames" rows="8"
                      placeholder="นายสมชาย รักดี&#10;นางสาวสมศรี มีสุข&#10;เด็กชายเก่งกาจ เรียนดี"
                      class="block w-full rounded-md border-slate-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"><?= htmlspecialchars($_POST['bulknames'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
          </div>
          <button type="submit"
                  class="w-full bg-blue-500 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg transition-all-200 shadow-md flex items-center justify-center space-x-2">
            <span>แยกชื่อ-สกุล</span>
            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
              <path clip-rule="evenodd" d="M3 3a1 1 0 011-1h12a1 1 0 011 1v3a1 1 0 01-.293.707L12 11.414V15a1 1 0 01-.293.707l-2 2A1 1 0 018 17v-5.586L3.293 6.707A1 1 0 013 6V3z" fill-rule="evenodd"/>
            </svg>
          </button>
        </form>
      </div>
    </section>

    <!-- Results Table -->
    <section class="lg:col-span-2">
      <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-slate-50">
          <h2 class="text-lg font-semibold text-slate-800">ผลลัพธ์การแยกข้อมูล</h2>
          <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">
            <?= count($bulkResults) ?> รายการ
          </span>
        </div>
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">คำนำหน้า</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">ชื่อ</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">นามสกุล</th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-slate-100">
              <?php if (empty($bulkResults)): ?>
              <tr>
                <td colspan="3" class="px-6 py-12 text-center text-slate-400 italic">
                  ยังไม่มีข้อมูล กรุณากรอกชื่อในช่องด้านซ้ายแล้วกดปุ่ม "แยกชื่อ-สกุล"
                </td>
              </tr>
              <?php else: ?>
              <?php foreach ($bulkResults as $row): ?>
              <tr class="hover:bg-slate-50 transition-colors duration-150">
                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-700">
                  <?= $row['prefix'] !== '' ? htmlspecialchars($row['prefix'], ENT_QUOTES, 'UTF-8') : '-' ?>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-slate-900">
                  <?= htmlspecialchars($row['firstname'], ENT_QUOTES, 'UTF-8') ?>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-700">
                  <?= $row['lastname'] !== '' ? htmlspecialchars($row['lastname'], ENT_QUOTES, 'UTF-8') : '-' ?>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <?php if (!empty($bulkResults)): ?>
        <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end">
          <a href="?tab=bulk" class="text-sm text-slate-500 hover:text-slate-700 font-medium px-3 py-1">ล้างข้อมูล</a>
        </div>
        <?php endif; ?>
      </div>
    </section>

  </div>
  <?php endif; ?>

</main>

<!-- Footer -->
<footer class="py-8 bg-white border-t border-slate-200 mt-auto">
  <div class="max-w-5xl mx-auto px-4 text-center">
    <p class="text-slate-400 text-sm">© 2025 Thai Name Splitter Utility Tool · ออกแบบเพื่อความสะดวกในการจัดการข้อมูล</p>
  </div>
</footer>

</body>
</html>
