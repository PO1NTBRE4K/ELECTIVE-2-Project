<?php
include 'includes/auth.php';

// Text columns that come straight from the form (form field names = column names).
$cols = [
    'employee_number', 'first_name', 'middle_name', 'last_name', 'suffix',
    'birth_date', 'gender', 'nationality', 'civil_status',
    'department', 'designation', 'qualified_dependents', 'employee_status', 'paydate',
    'contact_no', 'email', 'social_media_type', 'social_media_account',
    'address_line1', 'address_line2', 'city', 'province', 'country', 'zip_code',
];
$required = [
    'employee_number' => 'Employee Number',
    'first_name'      => 'First Name',
    'last_name'       => 'Last Name',
];
$errors = [];
$old = [];      // submitted values, so the form keeps them when there is an error
$success = '';

// Success message saved by the redirect below (stops a double save on refresh).
if (!empty($_SESSION['flash'])) {
    $success = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST)) {
        // PHP drops everything when the upload is bigger than post_max_size.
        $errors[] = 'The upload was too large. The photo must be under 2 MB.';
    } else {
        foreach ($cols as $c) {
            $old[$c] = trim($_POST[$c] ?? '');
        }

        // 1. Required fields
        foreach ($required as $c => $label) {
            if ($old[$c] === '') {
                $errors[] = "$label is required.";
            }
        }

        // 2. Duplicate employee number
        if ($old['employee_number'] !== '') {
            $stmt = $conn->prepare('SELECT 1 FROM employees WHERE employee_number = ?');
            $stmt->bind_param('s', $old['employee_number']);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $errors[] = 'Employee Number ' . $old['employee_number'] . ' already exists.';
            }
        }

        // 3. Photo (optional): image only, under 2 MB
        $file = $_FILES['photo'] ?? null;
        $ext = '';
        if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
                $errors[] = 'The photo must be under 2 MB.';
            } elseif ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'The photo could not be uploaded. Please try again.';
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $errors[] = 'The photo must be under 2 MB.';
            } else {
                $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png',
                          IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
                $info = @getimagesize($file['tmp_name']);   // reads the real file, not just its name
                if (!$info || !isset($types[$info[2]])) {
                    $errors[] = 'The photo must be a JPG, PNG, GIF or WEBP image.';
                } else {
                    $ext = $types[$info[2]];
                }
            }
        }

        // 4. Save: move the photo, then INSERT
        if (!$errors) {
            $picture = '';
            if ($ext !== '') {
                $name = bin2hex(random_bytes(8)) . '.' . $ext;   // unique file name
                if (move_uploaded_file($file['tmp_name'], __DIR__ . '/uploads/' . $name)) {
                    $picture = 'uploads/' . $name;
                } else {
                    $errors[] = 'The photo could not be saved on the server.';
                }
            }
        }
        if (!$errors) {
            $vals = [];
            foreach ($cols as $c) {
                // Empty dates are stored as NULL
                $vals[] = ($old[$c] === '' && in_array($c, ['birth_date', 'paydate'])) ? null : $old[$c];
            }
            $vals[] = $picture;
            $names = array_merge($cols, ['picture_path']);
            $sql = 'INSERT INTO employees (' . implode(', ', $names) . ') VALUES ('
                 . implode(', ', array_fill(0, count($names), '?')) . ')';
            try {
                $stmt = $conn->prepare($sql);
                $stmt->bind_param(str_repeat('s', count($names)), ...$vals);
                $stmt->execute();
                $_SESSION['flash'] = 'Employee saved successfully.';
                header('Location: employee_register.php');
                exit;
            } catch (mysqli_sql_exception $e) {
                if ($picture !== '') {
                    @unlink(__DIR__ . '/' . $picture);   // do not leave an orphan photo
                }
                $errors[] = ($e->getCode() === 1062)
                    ? 'Employee Number ' . $old['employee_number'] . ' already exists.'
                    : 'The employee could not be saved. Please check the values and try again.';
            }
        }
    }
}

// Helpers for refilling the form after an error
function v($k) { global $old; return htmlspecialchars($old[$k] ?? '', ENT_QUOTES, 'UTF-8'); }
function sel($k, $opt) { global $old; return (($old[$k] ?? '') === $opt) ? 'selected' : ''; }

// Defaults for a blank form (first load and after Cancel; submitted values win after an error)
if (!isset($old['nationality'])) { $old['nationality'] = 'Filipino'; }
if (!isset($old['country']))     { $old['country'] = 'Philippines'; }

// Country dropdown list
$countries = explode(';', "Afghanistan;Albania;Algeria;Andorra;Angola;Antigua and Barbuda;Argentina;Armenia;Australia;Austria;Azerbaijan;Bahamas;Bahrain;Bangladesh;Barbados;Belarus;Belgium;Belize;Benin;Bhutan;Bolivia;Bosnia and Herzegovina;Botswana;Brazil;Brunei;Bulgaria;Burkina Faso;Burundi;Cabo Verde;Cambodia;Cameroon;Canada;Central African Republic;Chad;Chile;China;Colombia;Comoros;Congo (Democratic Republic of the);Congo (Republic of the);Costa Rica;Côte d'Ivoire;Croatia;Cuba;Cyprus;Czechia;Denmark;Djibouti;Dominica;Dominican Republic;Ecuador;Egypt;El Salvador;Equatorial Guinea;Eritrea;Estonia;Eswatini;Ethiopia;Fiji;Finland;France;Gabon;Gambia;Georgia;Germany;Ghana;Greece;Grenada;Guatemala;Guinea;Guinea-Bissau;Guyana;Haiti;Honduras;Hungary;Iceland;India;Indonesia;Iran;Iraq;Ireland;Israel;Italy;Jamaica;Japan;Jordan;Kazakhstan;Kenya;Kiribati;Kosovo;Kuwait;Kyrgyzstan;Laos;Latvia;Lebanon;Lesotho;Liberia;Libya;Liechtenstein;Lithuania;Luxembourg;Madagascar;Malawi;Malaysia;Maldives;Mali;Malta;Marshall Islands;Mauritania;Mauritius;Mexico;Micronesia;Moldova;Monaco;Mongolia;Montenegro;Morocco;Mozambique;Myanmar;Namibia;Nauru;Nepal;Netherlands;New Zealand;Nicaragua;Niger;Nigeria;North Korea;North Macedonia;Norway;Oman;Pakistan;Palau;Palestine;Panama;Papua New Guinea;Paraguay;Peru;Philippines;Poland;Portugal;Qatar;Romania;Russia;Rwanda;Saint Kitts and Nevis;Saint Lucia;Saint Vincent and the Grenadines;Samoa;San Marino;Sao Tome and Principe;Saudi Arabia;Senegal;Serbia;Seychelles;Sierra Leone;Singapore;Slovakia;Slovenia;Solomon Islands;Somalia;South Africa;South Korea;South Sudan;Spain;Sri Lanka;Sudan;Suriname;Sweden;Switzerland;Syria;Taiwan;Tajikistan;Tanzania;Thailand;Timor-Leste;Togo;Tonga;Trinidad and Tobago;Tunisia;Türkiye;Turkmenistan;Tuvalu;Uganda;Ukraine;United Arab Emirates;United Kingdom;United States;Uruguay;Uzbekistan;Vanuatu;Vatican City;Venezuela;Vietnam;Yemen;Zambia;Zimbabwe");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/svg+xml" href="img/logo.svg">
</head>
<body>
<div class="layout">
    <?php include 'includes/sidebar.php'; ?>
    <main class="main-area">
       <h1 class="page-title">SE-RI`S EMPLOYEE PERSONAL INFORMATION</h1>
        <?php if ($success): ?>
            <div class="reg-msg reg-msg-ok"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if ($errors): ?>
            <div class="reg-msg reg-msg-error">
                <?php foreach ($errors as $e): ?>
                    <div><?= htmlspecialchars($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form class="reg-form" method="post" enctype="multipart/form-data" action="employee_register.php">

            <div class="reg-top">
                <div class="reg-photo">
                    <div class="reg-photo-box">
                        <img id="preview" alt="Photo preview" hidden>
                        <span id="preview-empty">No photo</span>
                    </div>
                    <input type="file" id="photo" name="photo" class="reg-file-input" accept="image/jpeg,image/png,image/gif,image/webp">
                    <label for="photo" class="reg-file-btn">Choose file</label>
                </div>

                <div class="reg-panel reg-top-fields">
                    <div class="reg-row reg-cols-name">
                        <div class="reg-field"><label for="first_name">First Name *</label>
                            <input type="text" id="first_name" name="first_name" maxlength="50" value="<?= v('first_name') ?>" required></div>
                        <div class="reg-field"><label for="middle_name">Middle Name</label>
                            <input type="text" id="middle_name" name="middle_name" maxlength="50" value="<?= v('middle_name') ?>"></div>
                        <div class="reg-field"><label for="last_name">Last Name *</label>
                            <input type="text" id="last_name" name="last_name" maxlength="50" value="<?= v('last_name') ?>" required></div>
                        <div class="reg-field"><label for="suffix">Suffix</label>
                            <input type="text" id="suffix" name="suffix" maxlength="10" value="<?= v('suffix') ?>"></div>
                    </div>
                    <div class="reg-row reg-cols-4">
                        <div class="reg-field"><label for="birth_date">Date of Birth</label>
                            <input type="date" id="birth_date" name="birth_date" value="<?= v('birth_date') ?>"></div>
                        <div class="reg-field"><label for="gender">Gender</label>
                            <select id="gender" name="gender">
                                <option value="">-- select one --</option>
                                <option <?= sel('gender', 'Male') ?>>Male</option>
                                <option <?= sel('gender', 'Female') ?>>Female</option>
                            </select></div>
                        <div class="reg-field"><label for="nationality">Nationality</label>
                            <input type="text" id="nationality" name="nationality" maxlength="50" value="<?= v('nationality') ?>"></div>
                        <div class="reg-field"><label for="civil_status">Civil Status</label>
                            <select id="civil_status" name="civil_status">
                                <option value="">-- select one --</option>
                                <option <?= sel('civil_status', 'Single') ?>>Single</option>
                                <option <?= sel('civil_status', 'Married') ?>>Married</option>
                                <option <?= sel('civil_status', 'Widowed') ?>>Widowed</option>
                                <option <?= sel('civil_status', 'Separated') ?>>Separated</option>
                            </select></div>
                    </div>
                </div>
            </div>

            <div class="reg-panel">
                <div class="reg-row reg-cols-3">
                    <div class="reg-field"><label for="department">Department</label>
                        <input type="text" id="department" name="department" maxlength="100" value="<?= v('department') ?>"></div>
                    <div class="reg-field"><label for="designation">Designation</label>
                        <input type="text" id="designation" name="designation" maxlength="100" value="<?= v('designation') ?>"></div>
                    <div class="reg-field"><label for="qualified_dependents">Qualified Dep. Status</label>
                        <input type="text" id="qualified_dependents" name="qualified_dependents" maxlength="20" value="<?= v('qualified_dependents') ?>"></div>
                </div>
                <div class="reg-row reg-cols-status">
                    <div class="reg-field"><label for="employee_status">Employee Status</label>
                        <input type="text" id="employee_status" name="employee_status" maxlength="30" value="<?= v('employee_status') ?>"></div>
                    <div class="reg-field"><label for="paydate">Paydate</label>
                        <input type="date" id="paydate" name="paydate" value="<?= v('paydate') ?>"></div>
                    <div class="reg-field"><label for="employee_number">Employee Number *</label>
                        <input type="text" id="employee_number" name="employee_number" maxlength="20" value="<?= v('employee_number') ?>" required></div>
                </div>
            </div>

            <h2 class="reg-heading">Contact Info</h2>
            <div class="reg-panel">
                <div class="reg-row reg-cols-2">
                    <div class="reg-field"><label for="contact_no">Contact No.</label>
                        <input type="text" id="contact_no" name="contact_no" maxlength="30" value="<?= v('contact_no') ?>"></div>
                    <div class="reg-field"><label for="email">Email</label>
                        <input type="email" id="email" name="email" maxlength="100" value="<?= v('email') ?>"></div>
                </div>
                <div class="reg-row reg-cols-2">
                    <div class="reg-field"><label for="social_media_type">Other (Social Media)</label>
                        <input type="text" id="social_media_type" name="social_media_type" maxlength="50" value="<?= v('social_media_type') ?>"></div>
                    <div class="reg-field"><label for="social_media_account">Social Media Account ID/No.</label>
                        <input type="text" id="social_media_account" name="social_media_account" maxlength="100" value="<?= v('social_media_account') ?>"></div>
                </div>
            </div>

            <h2 class="reg-heading">Address</h2>
            <div class="reg-panel">
                <div class="reg-row">
                    <div class="reg-field"><label for="address_line1">Address Line 1</label>
                        <input type="text" id="address_line1" name="address_line1" maxlength="150" value="<?= v('address_line1') ?>"></div>
                </div>
                <div class="reg-row reg-cols-line2">
                    <div class="reg-field"><label for="address_line2">Address Line 2</label>
                        <input type="text" id="address_line2" name="address_line2" maxlength="150" value="<?= v('address_line2') ?>"></div>
                </div>
                <div class="reg-row reg-cols-2">
                    <div class="reg-field"><label for="city">City/Municipality</label>
                        <input type="text" id="city" name="city" maxlength="100" value="<?= v('city') ?>"></div>
                    <div class="reg-field"><label for="province">State/Province</label>
                        <input type="text" id="province" name="province" maxlength="100" value="<?= v('province') ?>"></div>
                </div>
                <div class="reg-row reg-cols-country">
                    <div class="reg-field"><label for="country">Country</label>
                        <select id="country" name="country">
                            <?php foreach ($countries as $country): ?>
                                <option <?= sel('country', $country) ?>><?= htmlspecialchars($country) ?></option>
                            <?php endforeach; ?>
                        </select></div>
                    <div class="reg-field"><label for="zip_code">Zip Code</label>
                        <input type="text" id="zip_code" name="zip_code" maxlength="20" value="<?= v('zip_code') ?>"></div>
                </div>
                <div class="reg-row">
                    <div class="reg-field"><label for="picture_path">Picture Path</label>
                        <input type="text" id="picture_path" readonly placeholder="Filled in when you choose a file"></div>
                </div>
            </div>

            <div class="reg-actions">
                <button type="submit" class="reg-btn reg-btn-save">Save</button>
                <a href="employee_register.php" class="reg-btn reg-btn-cancel">Cancel</a>
            </div>
        </form>
    </main>
</div>

<script>
// Show the chosen photo and its file name. Nothing is uploaded until Save.
document.getElementById('photo').addEventListener('change', function () {
    var img = document.getElementById('preview');
    var empty = document.getElementById('preview-empty');
    var path = document.getElementById('picture_path');
    if (this.files && this.files[0]) {
        img.src = URL.createObjectURL(this.files[0]);
        img.hidden = false;
        empty.hidden = true;
        path.value = this.files[0].name;
    } else {
        img.hidden = true;
        empty.hidden = false;
        path.value = '';
    }
});
</script>
</body>
</html>