    // Reuse exam (create copy)
    async function reuseExam(examId) {
        try {
            // 1. Fetch exam details
            const response = await fetch(`${CONFIG.apiEndpoint}?id=${examId}`);
            const data = await response.json();

            if (!data.success || !data.exam) {
                throw new Error(data.message || 'Failed to fetch exam details');
            }

            const exam = data.exam;

            // 2. Prepare payload for new exam
            const payload = {
                title: `${exam.title} (Copy)`,
                description: exam.description,
                instructions: exam.instructions,
                subject: exam.subject, // or subject_id if available, but API seems to use subject name sometimes?
                // Wait, API POST uses 'section_id', 'subject' (name), etc.
                // fetch returns 'subject' as name.
                // We need section_id. fetch returns section_id.
                section_id: exam.section_id,
                duration: exam.duration,
                start_time: new Date().toISOString().slice(0, 16).replace('T', ' '), // Set to now
                difficulty_level: exam.difficulty_level,
                required_pass_rate: exam.required_pass_rate,
                status: 'draft',
                shuffle_questions: exam.shuffle_questions,
                shuffle_options: exam.shuffle_options,
                prevent_backtracking: exam.prevent_backtracking,
                show_results_after: exam.show_results_after,
                show_correct_answers: exam.show_correct_answers,
                allow_review: exam.allow_review,
                disable_copy_paste: exam.disable_copy_paste,
                fullscreen_mode: exam.fullscreen_mode,
                detect_tab_switch: exam.detect_tab_switch,
                require_webcam: exam.require_webcam,
                face_detection: exam.face_detection,
                requires_approval: exam.requires_approval,
                
                questions: (exam.questions || []).map((q, index) => {
                    const isBank = q.type === 'bank' || !!q.bank_question_id;
                    if (isBank) {
                        return {
                            type: 'bank',
                            bank_question_id: q.bank_question_id || q.question_id,
                            points: q.points,
                            order_index: index + 1
                        };
                    }
                    // Custom
                    return {
                        type: 'custom',
                        question_text: q.question_text,
                        question_type: q.question_type,
                        difficulty: q.difficulty,
                        points: q.points,
                        explanation: q.explanation,
                        options: (q.options || []).map(o => ({
                            option_text: o.option_text || o.text,
                            is_correct: o.is_correct
                        })),
                        order_index: index + 1
                    };
                })
            };

            // 3. Create new exam
            const createResponse = await fetch(CONFIG.apiEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json'
                },
                body: JSON.stringify(payload)
            });

            const createResult = await createResponse.json();

            if (createResult.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Success',
                    text: 'Exam duplicated successfully. Opening editor...',
                    timer: 1500,
                    showConfirmButton: false
                });
                
                loadExams();
                loadStats();
                
                // Open editor for the new exam
                if (createResult.exam_id) {
                    setTimeout(() => {
                        editExam(createResult.exam_id);
                    }, 500);
                }
            } else {
                throw new Error(createResult.message || 'Failed to create copy');
            }

        } catch (error) {
            console.error('[Exams] Reuse error:', error);
            Swal.fire('Error', 'Failed to reuse exam: ' + error.message, 'error');
        }
    }
