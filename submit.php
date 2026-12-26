<?php
declare(strict_types=1);

/**
 * Helper to safely escape output for HTML rendering.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Allowed option lists matching index.html
$allowedGenders = ['Male', 'Female', 'Other'];
$allowedQualifications = [
    '10th / SSC',
    '12th / HSC',
    'Diploma',
    "Bachelor's Degree",
    "Master's Degree",
    'Ph.D.',
];
$allowedCourses = [
    'Full Stack Web Development',
    'Data Science & AI',
    'Cloud Computing & DevOps',
    'Cyber Security',
    'Mobile App Development',
    'UI/UX Design',
];
$allowedSkills = [
    'HTML5 & CSS3',
    'JavaScript & jQuery',
    'PHP & MySQL',
    'Python',
    'Java',
    'Git & GitHub',
];

$errors = [];
$data = [];
$uploadedPhotoPath = '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $errors[] = 'Invalid request method. Please submit the registration form.';
} else {
    // Retrieve and trim text inputs
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $dob = trim((string)($_POST['dob'] ?? ''));
    $gender = trim((string)($_POST['gender'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $mobile = trim((string)($_POST['mobile'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));
    $state = trim((string)($_POST['state'] ?? ''));
    $pincode = trim((string)($_POST['pincode'] ?? ''));
    $qualification = trim((string)($_POST['qualification'] ?? ''));
    $course = trim((string)($_POST['course'] ?? ''));
    $rawSkills = $_POST['skills'] ?? [];
    $declaration = $_POST['declaration'] ?? '';

    // Validate Full Name
    if ($fullName === '' || strlen($fullName) < 2 || !preg_match("/^[a-zA-Z.\s'-]+$/", $fullName)) {
        $errors[] = 'Please enter a valid full name.';
    }

    // Validate Date of Birth
    $dobObj = DateTime::createFromFormat('Y-m-d', $dob);
    $today = new DateTime('today');
    if (!$dobObj || $dobObj->format('Y-m-d') !== $dob || $dobObj > $today) {
        $errors[] = 'Please enter a valid date of birth (not in the future).';
    }

    // Validate Gender
    if (!in_array($gender, $allowedGenders, true)) {
        $errors[] = 'Please select a valid gender.';
    }

    // Validate Email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    // Validate 10-digit Mobile Number
    if (!preg_match('/^\d{10}$/', $mobile)) {
        $errors[] = 'Mobile number must be exactly 10 digits.';
    }

    // Validate Address
    if ($address === '' || strlen($address) < 5) {
        $errors[] = 'Please enter a complete residential address.';
    }

    // Validate State
    if ($state === '' || !preg_match('/^[a-zA-Z\s&-]+$/', $state)) {
        $errors[] = 'Please enter a valid state name.';
    }

    // Validate 6-digit Pincode
    if (!preg_match('/^\d{6}$/', $pincode)) {
        $errors[] = 'Pincode must be exactly 6 digits.';
    }

    // Validate Qualification
    if (!in_array($qualification, $allowedQualifications, true)) {
        $errors[] = 'Please select a valid qualification.';
    }

    // Validate Course
    if (!in_array($course, $allowedCourses, true)) {
        $errors[] = 'Please select a valid course.';
    }

    // Validate Skills
    $selectedSkills = [];
    if (is_array($rawSkills)) {
        foreach ($rawSkills as $skill) {
            $skillStr = trim((string)$skill);
            if (in_array($skillStr, $allowedSkills, true)) {
                $selectedSkills[] = $skillStr;
            }
        }
    }
    if (count($selectedSkills) === 0) {
        $errors[] = 'Please select at least one skill.';
    }

    // Validate Declaration
    if ($declaration !== '1') {
        $errors[] = 'You must accept the declaration to submit the form.';
    }

    // Validate Uploaded Photo (JPG or PNG, under 2 MB)
    $maxBytes = 2 * 1024 * 1024;
    if (!isset($_FILES['photo']) || $_FILES['photo']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Please upload your passport-size photo.';
    } elseif ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'File upload failed (error code: ' . (int)$_FILES['photo']['error'] . ').';
    } else {
        $tmpPath = $_FILES['photo']['tmp_name'];
        $fileSize = (int)$_FILES['photo']['size'];
        $origName = (string)$_FILES['photo']['name'];
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        // Detect actual MIME type securely on the server
        $mimeType = '';
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mimeType = (string)finfo_file($finfo, $tmpPath);
                finfo_close($finfo);
            }
        } elseif (function_exists('getimagesize')) {
            $imgInfo = @getimagesize($tmpPath);
            $mimeType = $imgInfo['mime'] ?? '';
        }

        $allowedMimeToExt = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
        ];

        if ($fileSize <= 0 || $fileSize >= $maxBytes) {
            $errors[] = 'Photo size must be under 2 MB.';
        } elseif (!array_key_exists($mimeType, $allowedMimeToExt) || !in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
            $errors[] = 'Only valid JPG or PNG images are allowed.';
        } elseif (empty($errors)) {
            // Save uploaded photo only when all form validations pass
            $uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
                $errors[] = 'Could not create uploads directory on the server.';
            } else {
                $safeFilename = uniqid('photo_', true) . '.' . $allowedMimeToExt[$mimeType];
                $destination = $uploadDir . DIRECTORY_SEPARATOR . $safeFilename;
                if (move_uploaded_file($tmpPath, $destination)) {
                    $uploadedPhotoPath = 'uploads/' . $safeFilename;
                } else {
                    $errors[] = 'Unable to save the uploaded photo.';
                }
            }
        }
    }

    if (empty($errors)) {
        $data = [
            'Full Name'           => $fullName,
            'Date of Birth'       => $dob,
            'Gender'              => $gender,
            'Email Address'       => $email,
            'Mobile Number'       => $mobile,
            'Residential Address' => $address,
            'State'               => $state,
            'Pincode'             => $pincode,
            'Qualification'       => $qualification,
            'Course Applied For'  => $course,
            'Skills'              => implode(', ', $selectedSkills),
            'Declaration'         => 'Accepted',
            'Submitted On'        => date('d M Y, h:i A'),
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Summary</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <main class="page-wrapper">
        <div class="card">
            <header class="card-header">
                <h1><?php echo empty($errors) ? 'Application Submitted Successfully' : 'Submission Error'; ?></h1>
                <p><?php echo empty($errors) ? 'Below is a summary of your submitted registration details.' : 'Please review the issues found below and try again.'; ?></p>
            </header>

            <div class="result-body">
                <?php if (!empty($errors)): ?>
                    <div class="status-banner status-error">
                        <strong>Validation Failed:</strong>
                        <ul class="error-list">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo e($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="form-actions no-print">
                        <a href="index.html" class="btn btn-primary">Back to Form</a>
                    </div>
                <?php else: ?>
                    <div class="status-banner status-success">
                        Thank you, <strong><?php echo e($data['Full Name']); ?></strong>! Your application has been received and verified.
                    </div>

                    <table class="result-table">
                        <tbody>
                            <tr>
                                <th>Applicant Photo</th>
                                <td>
                                    <img src="<?php echo e($uploadedPhotoPath); ?>" alt="Applicant Photo" class="result-photo">
                                </td>
                            </tr>
                            <?php foreach ($data as $label => $value): ?>
                                <tr>
                                    <th><?php echo e($label); ?></th>
                                    <td><?php echo nl2br(e($value)); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div class="form-actions no-print">
                        <a href="index.html" class="btn btn-secondary">Back to Form</a>
                        <button type="button" class="btn btn-primary" onclick="window.print();">Print Application</button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>
