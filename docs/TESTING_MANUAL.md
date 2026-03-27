# Testing Manual: Automated Violation Evidence System

This manual provides step-by-step instructions to test the automated webcam evidence capture and violation reporting system.

## 1. Prerequisites

- **Browser**: Chrome, Firefox, or Edge (modern version).
- **Hardware**: A functional webcam.
- **Accounts**:
    - **Admin Account**: To view global violation reports.
    - **Faculty Account**: To create exams and view course-specific violations.
    - **Student Account**: To take the exam and trigger violations.

## 2. Step 1: Create a Secure Exam (Faculty Role)

1.  **Login** as a **Faculty** member.
2.  Navigate to the **Exams** page.
3.  Click the **"Create New Exam"** button.
4.  **Step 1 (Questions)**: Add at least one question (you can use the "Bank" or "Generate" feature).
5.  **Step 2 (Settings)**:
    - Set _Question Behavior_ as desired.
6.  **Step 3 (Security)**:
    - **CRITICAL**: Check **"Require Webcam"**.
    - Ensure **"Detect Tab Switching"** is also checked.
    - Ensure **"Fullscreen Mode"** is checked.
7.  **Step 4 (Basic Info)**:
    - Enter a title (e.g., "Test Security Exam").
    - Select a section.
    - Set a start date (Today) and duration.
8.  **Step 5 (Review)**: Confirm details and click **"Create Exam"**.

## 3. Step 2: Trigger a Violation (Student Role)

1.  **Login** as a **Student** (use an incognito window or a different browser to keep the Faculty session open if desired).
2.  Navigate to the **Exams** page.
3.  Find the "Test Security Exam" you just created and click **"Take Exam"**.
4.  **Permissions**:
    - When prompted, **Allow** camera access.
    - **Allow** fullscreen mode.
5.  **Start Exam**: Enter the exam interface.
6.  **Trigger Violation**:
    - **Action**: Press `Alt+Tab` or click on another browser tab/window to switch focus away from the exam.
    - **Observation**: You should see a warning modal: _"Warning: Tab switching detected! This event has been logged."_
    - **Behind the Scenes**: The system automatically captures a webcam screenshot and uploads it to the server.
7.  **Complete Exam**: Answer the question and submit (optional, but good for closing the loop).

## 4. Step 3: Verify Evidence (Admin Role)

1.  **Login** as an **Admin**.
2.  Navigate to the **Violation Reports** page (`/admin/violation_reports.php` or similar in sidebar).
3.  **Locate Record**:
    - Look for the most recent entry.
    - **Student**: Name of the student account used.
    - **Type**: "Tab Switch" or "Focus Lost".
4.  **View Evidence**:
    - Click the **"View Evidence"** button (or camera icon) in the "Evidence" column.
    - **Expected Result**: A new tab should open displaying the photo captured at the exact moment of the violation.

## 5. Step 4: Verify Evidence (Faculty Role)

1.  **Login** as the **Faculty** member who created the exam.
2.  Navigate to the **Violations** or **Monitor** page for the specific exam.
3.  **Locate Record**: Find the violation entry for the student.
4.  **View Evidence**:
    - Click the **"View Proof"** or **"Evidence"** button.
    - **Expected Result**: A modal should appear showing the captured photo along with timestamp and violation details.

## 6. Troubleshooting

| Issue                         | Possible Cause                                | Solution                                                                                                |
| :---------------------------- | :-------------------------------------------- | :------------------------------------------------------------------------------------------------------ |
| **"Camera not found"**        | Browser permission denied or hardware issue.  | Check browser settings (lock icon in address bar) and ensure webcam is connected.                       |
| **No Evidence Link**          | Violation recorded but upload failed.         | Check server `uploads/evidence/` directory permissions. Ensure `php.ini` allows file uploads.           |
| **"Tab Switch" not detected** | Browser didn't fire `visibilitychange` event. | Try completely minimizing the window or clicking a different app in the taskbar.                        |
| **Duplicate Violations**      | Rapid switching.                              | The system has a debounce timer (default 3s) to prevent spamming uploads. Wait 5 seconds between tests. |

## 7. Technical Details

- **Evidence Path**: Saved in `c:\xampp\htdocs\NewFolder\uploads\evidence\`.
- **Database**: Records are stored in the `violations` table, linked to `exam_session_states`.
- **Security**: Evidence files are named with unique hashes to prevent guessing.
