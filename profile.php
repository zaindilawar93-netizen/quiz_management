<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';
$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $name = $_POST['name'];
    $password = $_POST['password'];

    if (!empty($name)) {
        $profile_picture = null;
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['profile_picture']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            if (in_array($ext, $allowed)) {
                $new_filename = uniqid() . '.' . $ext;
                $upload_dir = 'uploads/profiles/';
                
                if (!is_dir($upload_dir)) {
                    // Try to create the directory
                    if(!mkdir($upload_dir, 0777, true)) {
                         $error = "Failed to create upload directory.";
                    }
                }
                
                if (empty($error) && move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_dir . $new_filename)) {
                    $profile_picture = $new_filename;
                } elseif(empty($error)) {
                    $error = "Failed to upload image.";
                }
            } else {
                $error = "Invalid file format. Only JPG, PNG, GIF are allowed.";
            }
        }

        if (empty($error)) {
            if (!empty($password)) {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                if ($profile_picture) {
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, password = ?, profile_picture = ? WHERE id = ?");
                    $stmt->execute([$name, $hashed, $profile_picture, $user_id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, password = ? WHERE id = ?");
                    $stmt->execute([$name, $hashed, $user_id]);
                }
            } else {
                if ($profile_picture) {
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, profile_picture = ? WHERE id = ?");
                    $stmt->execute([$name, $profile_picture, $user_id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET name = ? WHERE id = ?");
                    $stmt->execute([$name, $user_id]);
                }
            }
            $_SESSION['user_name'] = $name;
            if ($profile_picture) {
                $_SESSION['profile_picture'] = $profile_picture;
            }
            $success = "Profile updated successfully!";
        }
    } else {
        $error = "Name cannot be empty.";
    }
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

include 'views/layout/header.php';
include 'views/layout/sidebar.php';
?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <h1>My Profile</h1>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <?php if($success): ?>
                        <div class="alert alert-success mt-3"><?php echo $success; ?></div>
                    <?php endif; ?>
                    <?php if($error): ?>
                        <div class="alert alert-danger mt-3"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <div class="card card-primary card-outline shadow-sm border-0" style="border-radius: 15px; border-top: 4px solid #764ba2;">
                        <div class="card-body box-profile text-center py-5">
                            <form action="profile.php" method="POST" enctype="multipart/form-data" class="text-left mt-2">
                                <input type="hidden" name="update_profile" value="1">
                                
                                <div class="text-center mb-4 position-relative">
                                    <label for="profile_picture" style="cursor: pointer; position: relative; display: inline-block;" title="Click to change picture">
                                        <?php if(!empty($user['profile_picture'])): ?>
                                            <img class="profile-user-img img-fluid img-circle elevation-2"
                                                 src="uploads/profiles/<?php echo htmlspecialchars($user['profile_picture']); ?>"
                                                 alt="User profile picture" style="width: 128px; height: 128px; object-fit: cover;" id="profile_preview">
                                        <?php else: ?>
                                            <img class="profile-user-img img-fluid img-circle elevation-2"
                                                 src="https://ui-avatars.com/api/?name=<?php echo urlencode($user['name']); ?>&background=764ba2&color=fff&size=128"
                                                 alt="User profile picture" id="profile_preview" style="width: 128px; height: 128px; object-fit: cover;">
                                        <?php endif; ?>
                                        <div style="position: absolute; bottom: 0; right: 0; background: var(--primary-color, #764ba2); color: #fff; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 3px solid white; box-shadow: 0 2px 5px rgba(0,0,0,0.2);">
                                            <i class="fas fa-camera"></i>
                                        </div>
                                    </label>
                                    <input type="file" name="profile_picture" id="profile_picture" class="d-none" accept="image/*" onchange="previewImage(event)" style="display: none;">
                                </div>

                                <h3 class="profile-username text-center font-weight-bold"><?php echo htmlspecialchars($user['name']); ?></h3>
                                <p class="text-muted text-center mb-5"><?php echo ucfirst($user['role']); ?></p>

                                <div class="form-group">
                                    <label>Email Address (Cannot change)</label>
                                    <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                                </div>
                                <div class="form-group">
                                    <label>Full Name</label>
                                    <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>New Password (Leave blank to keep current)</label>
                                    <input type="password" name="password" class="form-control" placeholder="Enter new password">
                                </div>
                                <button type="submit" class="btn btn-primary btn-block mt-4" style="background: var(--primary-gradient); border: 0;">Update Profile</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include 'views/layout/footer.php'; ?>

<script>
function previewImage(event) {
    var reader = new FileReader();
    reader.onload = function(){
        var output = document.getElementById('profile_preview');
        output.src = reader.result;
    };
    if (event.target.files[0]) {
        reader.readAsDataURL(event.target.files[0]);
    }
}
</script>
