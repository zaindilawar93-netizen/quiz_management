<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$quiz_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user_id'];

// Verify assignment
$stmt = $pdo->prepare("SELECT * FROM quiz_assignments WHERE quiz_id = ? AND user_id = ? AND status = 'pending'");
$stmt->execute([$quiz_id, $user_id]);
$assignment = $stmt->fetch();

if (!$assignment) {
    die("Error: This quiz is not assigned to you or you have already attempted it.");
}

// Fetch Quiz and Questions
$quiz = $pdo->prepare("SELECT * FROM quizzes WHERE id = ?");
$quiz->execute([$quiz_id]);
$quizData = $quiz->fetch();

$questionsStmt = $pdo->prepare("SELECT * FROM questions WHERE quiz_id = ?");
$questionsStmt->execute([$quiz_id]);
$questions = $questionsStmt->fetchAll();

if ($quizData['shuffle_questions']) {
    shuffle($questions);
}

include 'views/layout/header.php';
?>

<div class="content-wrapper ml-0"> <!-- Removed sidebar margin for focus mode -->
    <section class="content mt-4">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-10">
                    <div class="card shadow-lg border-0" style="border-radius: 20px;">
                        <div class="card-header bg-white border-bottom-0 d-flex justify-content-between align-items-center py-4">
                            <h3 class="font-weight-bold mb-0"><?php echo htmlspecialchars($quizData['title']); ?></h3>
                            <div id="quiz-timer" class="h4 font-weight-bold text-danger mb-0" data-time="<?php echo $quizData['time_limit']; ?>">
                                <i class="fas fa-clock mr-2"></i> <span id="time-display">00:00</span>
                            </div>
                        </div>
                        <div class="card-body p-5">
                            <form id="quizForm" action="submit_quiz.php" method="POST">
                                <input type="hidden" name="quiz_id" value="<?php echo $quiz_id; ?>">
                                
                                <div id="questions-container">
                                    <div class="question-block active" id="q-info">
                                        <h4 class="mb-4">
                                            <i class="fas fa-user-graduate text-primary mr-2"></i> Student Information
                                        </h4>
                                        <div class="alert alert-info border-0 shadow-sm mb-4">
                                            <i class="fas fa-info-circle mr-2"></i> Please provide your details before starting the quiz.
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <div class="form-group">
                                                    <label class="font-weight-bold">Full Name <span class="text-danger">*</span></label>
                                                    <input type="text" name="student_info_name" class="form-control" placeholder="Enter your full name" required>
                                                </div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <div class="form-group">
                                                    <label class="font-weight-bold">Roll Number <span class="text-danger">*</span></label>
                                                    <input type="text" name="student_info_roll_no" class="form-control" placeholder="e.g. 1042" required>
                                                </div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <div class="form-group">
                                                    <label class="font-weight-bold">Class / Section <span class="text-danger">*</span></label>
                                                    <input type="text" name="student_info_class" class="form-control" placeholder="e.g. BSCS-4A" required>
                                                </div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <div class="form-group">
                                                    <label class="font-weight-bold">Registration Number <span class="text-danger">*</span></label>
                                                    <input type="text" name="student_info_reg_no" class="form-control" placeholder="e.g. SP24-BCS-001" required>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <?php foreach ($questions as $index => $q): ?>
                                        <div class="question-block d-none" id="q-<?php echo $index; ?>">
                                            <h4 class="mb-4">
                                                <span class="badge badge-primary mr-2">Q<?php echo ($index + 1); ?></span>
                                                <?php echo htmlspecialchars($q['question_text']); ?>
                                            </h4>
                                            
                                            <div class="options-group ml-4 mt-4">
                                                <?php
                                                $optsStmt = $pdo->prepare("SELECT * FROM options WHERE question_id = ?");
                                                $optsStmt->execute([$q['id']]);
                                                $options = $optsStmt->fetchAll();
                                                foreach ($options as $optIndex => $o):
                                                ?>
                                                    <div class="custom-control custom-radio mb-3 p-3 border rounded option-box" style="cursor: pointer;">
                                                        <input type="radio" id="opt-<?php echo $o['id']; ?>" name="answers[<?php echo $q['id']; ?>]" value="<?php echo $o['id']; ?>" class="custom-control-input">
                                                        <label class="custom-control-label w-100" for="opt-<?php echo $o['id']; ?>" style="cursor: pointer;">
                                                            <?php echo htmlspecialchars($o['option_text']); ?>
                                                        </label>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <div class="navigation-buttons d-flex justify-content-between mt-5 pt-4 border-top">
                                    <button type="button" class="btn btn-outline-secondary px-4 disabled" id="prevBtn" onclick="navigate(-1)">Previous</button>
                                    <div class="progress flex-grow-1 mx-4" style="height: 10px; align-self: center;">
                                        <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%" id="quizProgress"></div>
                                    </div>
                                    <button type="button" class="btn btn-primary px-5 shadow" id="nextBtn" onclick="navigate(1)" style="background: var(--primary-gradient); border:0;">Begin Quiz</button>
                                    <button type="submit" class="btn btn-success px-5 shadow d-none" id="submitBtn">Submit Quiz</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<style>
    .option-box:hover { background-color: #f8f9fa; border-color: #667eea !important; }
    .option-box input:checked + label { font-weight: bold; color: #667eea; }
    body.sidebar-mini.sidebar-collapse .content-wrapper, body.sidebar-mini.sidebar-collapse .main-footer, body.sidebar-mini.sidebar-collapse .main-header { margin-left: 0 !important; }
</style>

<script>
    let currentQ = -1; // -1 represents the info form
    const totalQ = <?php echo count($questions); ?>;
    
    // Timer Logic
    let timeLeft = <?php echo $quizData['time_limit']; ?> * 60;
    const timeDisplay = document.getElementById('time-display');
    let timerStarted = false;
    let timerInterval;

    function startTimer() {
        if (timerStarted) return;
        timerStarted = true;
        timerInterval = setInterval(() => {
            let minutes = Math.floor(timeLeft / 60);
            let seconds = timeLeft % 60;
            timeDisplay.innerText = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            
            if (timeLeft <= 0) {
                clearInterval(timerInterval);
                alert('Time is up! Your quiz will be submitted automatically.');
                document.getElementById('quizForm').submit();
            }
            timeLeft--;
        }, 1000);
    }

    function navigate(step) {
        if (currentQ === -1 && step === -1) return;
        if (currentQ === totalQ - 1 && step === 1) return;
        
        // Validate info form before moving to first question
        if (currentQ === -1 && step === 1) {
            let name = document.querySelector('input[name="student_info_name"]').value.trim();
            let roll = document.querySelector('input[name="student_info_roll_no"]').value.trim();
            let cls = document.querySelector('input[name="student_info_class"]').value.trim();
            let reg = document.querySelector('input[name="student_info_reg_no"]').value.trim();
            
            if (!name || !roll || !cls || !reg) {
                alert("Please fill in all your details before starting the quiz.");
                return;
            }
            startTimer(); // Start timer only when info form is completed
        }
        
        // Hide current
        let currentId = currentQ === -1 ? 'q-info' : `q-${currentQ}`;
        document.getElementById(currentId).classList.add('d-none');
        
        currentQ += step;
        
        // Show next
        let nextId = currentQ === -1 ? 'q-info' : `q-${currentQ}`;
        document.getElementById(nextId).classList.remove('d-none');
        
        // Update progress (Info form is 0 progress)
        let progWidth = currentQ === -1 ? 0 : ((currentQ + 1) / totalQ) * 100;
        document.getElementById('quizProgress').style.width = `${progWidth}%`;
        
        // Update buttons
        document.getElementById('prevBtn').classList.toggle('disabled', currentQ === -1);
        
        if (currentQ === totalQ - 1) {
            document.getElementById('nextBtn').classList.add('d-none');
            document.getElementById('submitBtn').classList.remove('d-none');
        } else {
            document.getElementById('nextBtn').classList.remove('d-none');
            document.getElementById('submitBtn').classList.add('d-none');
        }
        
        // Change Next text if on Info Form
        if (currentQ === -1) {
            document.getElementById('nextBtn').innerText = "Begin Quiz";
        } else {
            document.getElementById('nextBtn').innerText = "Next";
        }
    }

    // Auto-select radio when clicking the box
    document.querySelectorAll('.option-box').forEach(box => {
        box.addEventListener('click', () => {
            box.querySelector('input').checked = true;
        });
    });
</script>

<?php include 'views/layout/footer.php'; ?>
