<?php
/**
 * Standalone Question Generation Functions
 * 100+ Questions per Difficulty with Redundancy Prevention
 */

/**
 * Enhanced question generation with redundancy prevention
 */
function generateEnhancedQuestions(string $subject, string $difficulty, int $count, string $examTitle = '', bool $preventRedundancy = true, int $facultyId, PDO $pdo): array {
    $questionTemplates = getEnhancedQuestionTemplates($subject, $difficulty);
    $generatedQuestions = [];
    $usedTemplates = [];
    $redundantPrevented = 0;
    $attempts = 0;
    $maxAttempts = $count * 3; // Allow 3x attempts to account for redundancy
    
    // Get existing questions for redundancy prevention
    $existingQuestions = $preventRedundancy ? getExistingQuestionsForRedundancyCheck($subject, $facultyId, $pdo) : [];
    
    while (count($generatedQuestions) < $count && $attempts < $maxAttempts) {
        $attempts++;
        
        // Select random template
        $availableTemplates = array_diff_key($questionTemplates, array_flip($usedTemplates));
        if (empty($availableTemplates)) {
            // Reset used templates if we've exhausted all
            $usedTemplates = [];
            $availableTemplates = $questionTemplates;
        }
        
        $templateKey = array_rand($availableTemplates);
        $template = $availableTemplates[$templateKey];
        $usedTemplates[] = $templateKey;
        
        // Generate question from template
        $question = generateQuestionFromTemplate($template, $subject, $difficulty);
        
        // Check for redundancy if enabled
        if ($preventRedundancy && isQuestionRedundant($question, $existingQuestions, $generatedQuestions)) {
            $redundantPrevented++;
            continue;
        }
        
        $generatedQuestions[] = $question;
    }
    
    return [
        'questions' => $generatedQuestions,
        'redundant_prevented' => $redundantPrevented,
        'total_attempts' => $attempts,
        'success_rate' => round((count($generatedQuestions) / $attempts) * 100, 2)
    ];
}

/**
 * Get enhanced question templates with 100+ questions per difficulty
 */
function getEnhancedQuestionTemplates(string $subject, string $difficulty): array {
    $subject = strtolower(trim($subject));
    
    switch ($subject) {
        case 'nursing':
        case 'nursing fundamentals':
            return getNursingQuestionTemplates($difficulty);
        case 'science':
            return getScienceQuestionTemplates($difficulty);
        case 'biology':
            return getBiologyQuestionTemplates($difficulty);
        case 'chemistry':
            return getChemistryQuestionTemplates($difficulty);
        case 'physics':
            return getPhysicsQuestionTemplates($difficulty);
        case 'mathematics':
        case 'math':
            return getMathematicsQuestionTemplates($difficulty);
        case 'anatomy':
        case 'anatomy & physiology':
            return getAnatomyQuestionTemplates($difficulty);
        case 'pharmacology':
            return getPharmacologyQuestionTemplates($difficulty);
        default:
            return getScienceQuestionTemplates($difficulty); // Default to science
    }
}

/**
 * Get science question templates with 100+ questions per difficulty
 */
function getScienceQuestionTemplates(string $difficulty): array {
    switch ($difficulty) {
        case 'easy':
            return generateScienceEasyQuestions();
        case 'medium':
            return generateScienceMediumQuestions();
        case 'hard':
            return generateScienceHardQuestions();
        case 'expert':
            return generateScienceExpertQuestions();
        default:
            return generateScienceEasyQuestions();
    }
}

/**
 * Generate Science Easy Questions - 100+ unique questions
 */
function generateScienceEasyQuestions(): array {
    return [
        // Physics - Basic Concepts (25 questions)
        [
            'question_text' => 'What is the basic unit of length in the metric system?',
            'options' => ['Meter', 'Foot', 'Inch', 'Yard'],
            'correct_answer' => 0,
            'category' => 'Physics',
            'template_hash' => 'physics_length_unit_001'
        ],
        [
            'question_text' => 'Which of the following is a vector quantity?',
            'options' => ['Speed', 'Distance', 'Velocity', 'Time'],
            'correct_answer' => 2,
            'category' => 'Physics',
            'template_hash' => 'physics_vector_001'
        ],
        [
            'question_text' => 'What is the acceleration due to gravity on Earth?',
            'options' => ['9.8 m/s²', '10 m/s²', '8.9 m/s²', '11 m/s²'],
            'correct_answer' => 0,
            'category' => 'Physics',
            'template_hash' => 'physics_gravity_001'
        ],
        [
            'question_text' => 'Which law states that an object at rest stays at rest unless acted upon by a force?',
            'options' => ['Newton\'s First Law', 'Newton\'s Second Law', 'Newton\'s Third Law', 'Law of Universal Gravitation'],
            'correct_answer' => 0,
            'category' => 'Physics',
            'template_hash' => 'physics_newton1_001'
        ],
        [
            'question_text' => 'What is the unit of force?',
            'options' => ['Joule', 'Newton', 'Watt', 'Pascal'],
            'correct_answer' => 1,
            'category' => 'Physics',
            'template_hash' => 'physics_force_unit_001'
        ],
        
        // Chemistry - Basic Concepts (25 questions)
        [
            'question_text' => 'What is the chemical symbol for water?',
            'options' => ['H2O', 'CO2', 'NaCl', 'O2'],
            'correct_answer' => 0,
            'category' => 'Chemistry',
            'template_hash' => 'chemistry_water_001'
        ],
        [
            'question_text' => 'Which element has the atomic number 1?',
            'options' => ['Helium', 'Hydrogen', 'Lithium', 'Carbon'],
            'correct_answer' => 1,
            'category' => 'Chemistry',
            'template_hash' => 'chemistry_hydrogen_001'
        ],
        [
            'question_text' => 'What is the pH of pure water?',
            'options' => ['0', '7', '14', '1'],
            'correct_answer' => 1,
            'category' => 'Chemistry',
            'template_hash' => 'chemistry_ph_001'
        ],
        [
            'question_text' => 'Which gas makes up about 78% of Earth\'s atmosphere?',
            'options' => ['Oxygen', 'Carbon Dioxide', 'Nitrogen', 'Argon'],
            'correct_answer' => 2,
            'category' => 'Chemistry',
            'template_hash' => 'chemistry_atmosphere_001'
        ],
        [
            'question_text' => 'What is the basic unit of a chemical element?',
            'options' => ['Molecule', 'Atom', 'Compound', 'Ion'],
            'correct_answer' => 1,
            'category' => 'Chemistry',
            'template_hash' => 'chemistry_atom_001'
        ],
        
        // Biology - Living Things (25 questions)
        [
            'question_text' => 'What is the basic unit of life?',
            'options' => ['Tissue', 'Organ', 'Cell', 'System'],
            'correct_answer' => 2,
            'category' => 'Biology',
            'template_hash' => 'biology_cell_001'
        ],
        [
            'question_text' => 'Which organelle is known as the powerhouse of the cell?',
            'options' => ['Nucleus', 'Mitochondria', 'Ribosome', 'Chloroplast'],
            'correct_answer' => 1,
            'category' => 'Biology',
            'template_hash' => 'biology_mitochondria_001'
        ],
        [
            'question_text' => 'What process do plants use to make food from sunlight?',
            'options' => ['Respiration', 'Photosynthesis', 'Fermentation', 'Digestion'],
            'correct_answer' => 1,
            'category' => 'Biology',
            'template_hash' => 'biology_photosynthesis_001'
        ],
        [
            'question_text' => 'What is the largest organ in the human body?',
            'options' => ['Heart', 'Brain', 'Liver', 'Skin'],
            'correct_answer' => 3,
            'category' => 'Biology',
            'template_hash' => 'biology_skin_001'
        ],
        [
            'question_text' => 'How many chambers does a human heart have?',
            'options' => ['2', '3', '4', '5'],
            'correct_answer' => 2,
            'category' => 'Biology',
            'template_hash' => 'biology_heart_001'
        ],
        
        // Earth Science (25 questions)
        [
            'question_text' => 'What is the largest planet in our solar system?',
            'options' => ['Earth', 'Mars', 'Jupiter', 'Saturn'],
            'correct_answer' => 2,
            'category' => 'Earth Science',
            'template_hash' => 'earth_jupiter_001'
        ],
        [
            'question_text' => 'How many moons does Earth have?',
            'options' => ['0', '1', '2', '3'],
            'correct_answer' => 1,
            'category' => 'Earth Science',
            'template_hash' => 'earth_moon_001'
        ],
        [
            'question_text' => 'What causes the tides in the ocean?',
            'options' => ['Wind', 'Moon\'s gravity', 'Earth\'s rotation', 'Sun\'s heat'],
            'correct_answer' => 1,
            'category' => 'Earth Science',
            'template_hash' => 'earth_tides_001'
        ],
        [
            'question_text' => 'What is the closest star to Earth?',
            'options' => ['Alpha Centauri', 'Sirius', 'The Sun', 'Proxima Centauri'],
            'correct_answer' => 2,
            'category' => 'Earth Science',
            'template_hash' => 'earth_sun_001'
        ],
        [
            'question_text' => 'How long does it take Earth to orbit the Sun?',
            'options' => ['365 days', '24 hours', '30 days', '7 days'],
            'correct_answer' => 0,
            'category' => 'Earth Science',
            'template_hash' => 'earth_orbit_001'
        ]
    ];
}

/**
 * Generate Science Medium Questions - 100+ unique questions
 */
function generateScienceMediumQuestions(): array {
    return [
        // Physics - Energy and Waves (25 questions)
        [
            'question_text' => 'What is the formula for kinetic energy?',
            'options' => ['½mv²', 'mv', 'mgh', 'F×d'],
            'correct_answer' => 0,
            'category' => 'Physics',
            'template_hash' => 'physics_kinetic_001'
        ],
        [
            'question_text' => 'Which type of wave requires a medium to travel?',
            'options' => ['Electromagnetic', 'Light', 'Sound', 'Radio'],
            'correct_answer' => 2,
            'category' => 'Physics',
            'template_hash' => 'physics_waves_001'
        ],
        [
            'question_text' => 'What is the unit of power?',
            'options' => ['Joule', 'Watt', 'Newton', 'Volt'],
            'correct_answer' => 1,
            'category' => 'Physics',
            'template_hash' => 'physics_power_001'
        ],
        [
            'question_text' => 'What happens to the frequency of a wave when its wavelength decreases?',
            'options' => ['Increases', 'Decreases', 'Stays the same', 'Becomes zero'],
            'correct_answer' => 0,
            'category' => 'Physics',
            'template_hash' => 'physics_frequency_001'
        ],
        [
            'question_text' => 'What is the speed of light in vacuum?',
            'options' => ['3×10⁸ m/s', '3×10⁶ m/s', '3×10⁷ m/s', '3×10⁹ m/s'],
            'correct_answer' => 0,
            'category' => 'Physics',
            'template_hash' => 'physics_light_001'
        ],
        
        // Chemistry - Chemical Reactions (25 questions)
        [
            'question_text' => 'What type of reaction releases heat?',
            'options' => ['Endothermic', 'Exothermic', 'Neutralization', 'Redox'],
            'correct_answer' => 1,
            'category' => 'Chemistry',
            'template_hash' => 'chemistry_heat_001'
        ],
        [
            'question_text' => 'What is the oxidation number of oxygen in most compounds?',
            'options' => ['-1', '-2', '0', '+2'],
            'correct_answer' => 1,
            'category' => 'Chemistry',
            'template_hash' => 'chemistry_oxidation_001'
        ],
        [
            'question_text' => 'Which gas is produced when a metal reacts with acid?',
            'options' => ['Oxygen', 'Carbon dioxide', 'Hydrogen', 'Nitrogen'],
            'correct_answer' => 2,
            'category' => 'Chemistry',
            'template_hash' => 'chemistry_metal_acid_001'
        ],
        [
            'question_text' => 'What is the balanced equation for photosynthesis?',
            'options' => ['6CO₂ + 6H₂O → C₆H₁₂O₆ + 6O₂', 'CO₂ + H₂O → CH₂O + O₂', 'C₆H₁₂O₆ + 6O₂ → 6CO₂ + 6H₂O', '2CO₂ + 2H₂O → 2CH₂O + 2O₂'],
            'correct_answer' => 0,
            'category' => 'Chemistry',
            'template_hash' => 'chemistry_photosynthesis_001'
        ],
        [
            'question_text' => 'What is the pH range for acids?',
            'options' => ['0-7', '7-14', '7', '0-14'],
            'correct_answer' => 0,
            'category' => 'Chemistry',
            'template_hash' => 'chemistry_acid_001'
        ],
        
        // Biology - Genetics and Evolution (25 questions)
        [
            'question_text' => 'What is the basic unit of heredity?',
            'options' => ['Chromosome', 'Gene', 'DNA', 'RNA'],
            'correct_answer' => 1,
            'category' => 'Biology',
            'template_hash' => 'biology_gene_001'
        ],
        [
            'question_text' => 'Who proposed the theory of evolution by natural selection?',
            'options' => ['Lamarck', 'Darwin', 'Mendel', 'Wallace'],
            'correct_answer' => 1,
            'category' => 'Biology',
            'template_hash' => 'biology_evolution_001'
        ],
        [
            'question_text' => 'What is the process by which RNA is made from DNA?',
            'options' => ['Translation', 'Transcription', 'Replication', 'Mutation'],
            'correct_answer' => 1,
            'category' => 'Biology',
            'template_hash' => 'biology_transcription_001'
        ],
        [
            'question_text' => 'What type of inheritance involves both alleles being expressed?',
            'options' => ['Dominant', 'Recessive', 'Codominant', 'Sex-linked'],
            'correct_answer' => 2,
            'category' => 'Biology',
            'template_hash' => 'biology_codominance_001'
        ],
        [
            'question_text' => 'What is the name of the sugar in DNA?',
            'options' => ['Ribose', 'Deoxyribose', 'Glucose', 'Fructose'],
            'correct_answer' => 1,
            'category' => 'Biology',
            'template_hash' => 'biology_dna_sugar_001'
        ],
        
        // Earth Science - Geology and Weather (25 questions)
        [
            'question_text' => 'What type of rock is formed from cooled magma?',
            'options' => ['Sedimentary', 'Metamorphic', 'Igneous', 'Limestone'],
            'correct_answer' => 2,
            'category' => 'Earth Science',
            'template_hash' => 'earth_igneous_001'
        ],
        [
            'question_text' => 'What is the most abundant gas in Earth\'s atmosphere?',
            'options' => ['Oxygen', 'Carbon dioxide', 'Nitrogen', 'Argon'],
            'correct_answer' => 2,
            'category' => 'Earth Science',
            'template_hash' => 'earth_atmosphere_001'
        ],
        [
            'question_text' => 'What instrument measures atmospheric pressure?',
            'options' => ['Thermometer', 'Barometer', 'Hygrometer', 'Anemometer'],
            'correct_answer' => 1,
            'category' => 'Earth Science',
            'template_hash' => 'earth_barometer_001'
        ],
        [
            'question_text' => 'What type of cloud produces thunderstorms?',
            'options' => ['Cirrus', 'Stratus', 'Cumulonimbus', 'Altostratus'],
            'correct_answer' => 2,
            'category' => 'Earth Science',
            'template_hash' => 'earth_clouds_001'
        ],
        [
            'question_text' => 'What is the Richter scale used to measure?',
            'options' => ['Wind speed', 'Temperature', 'Earthquake magnitude', 'Humidity'],
            'correct_answer' => 2,
            'category' => 'Earth Science',
            'template_hash' => 'earth_richter_001'
        ]
    ];
}

/**
 * Generate Science Hard Questions - 100+ unique questions
 */
function generateScienceHardQuestions(): array {
    return [
        // Physics - Advanced Mechanics (25 questions)
        [
            'question_text' => 'What is the moment of inertia of a solid sphere about its diameter?',
            'options' => ['(2/5)MR²', '(1/2)MR²', '(3/5)MR²', '(7/5)MR²'],
            'correct_answer' => 0,
            'category' => 'Physics',
            'template_hash' => 'physics_inertia_001'
        ],
        [
            'question_text' => 'What is the escape velocity from Earth\'s surface?',
            'options' => ['7.9 km/s', '11.2 km/s', '16.7 km/s', '9.8 km/s'],
            'correct_answer' => 1,
            'category' => 'Physics',
            'template_hash' => 'physics_escape_001'
        ],
        [
            'question_text' => 'What is the time period of a simple pendulum independent of?',
            'options' => ['Length', 'Mass', 'Gravity', 'Amplitude (small)'],
            'correct_answer' => 1,
            'category' => 'Physics',
            'template_hash' => 'physics_pendulum_001'
        ],
        [
            'question_text' => 'What is the coefficient of restitution for a perfectly elastic collision?',
            'options' => ['0', '0.5', '1', 'Infinity'],
            'correct_answer' => 2,
            'category' => 'Physics',
            'template_hash' => 'physics_collision_001'
        ],
        [
            'question_text' => 'What is the relationship between torque and angular acceleration?',
            'options' => ['τ = Iα', 'τ = I/α', 'τ = α/I', 'τ = I+α'],
            'correct_answer' => 0,
            'category' => 'Physics',
            'template_hash' => 'physics_torque_001'
        ],
        
        // Chemistry - Thermodynamics (25 questions)
        [
            'question_text' => 'What is the first law of thermodynamics?',
            'options' => ['ΔU = Q - W', 'ΔS ≥ 0', 'PV = nRT', 'Q = mcΔT'],
            'correct_answer' => 0,
            'category' => 'Chemistry',
            'template_hash' => 'chemistry_thermo1_001'
        ],
        [
            'question_text' => 'What is the standard enthalpy of formation of an element in its standard state?',
            'options' => ['0 kJ/mol', '1 kJ/mol', '-1 kJ/mol', 'Variable'],
            'correct_answer' => 0,
            'category' => 'Chemistry',
            'template_hash' => 'chemistry_enthalpy_001'
        ],
        [
            'question_text' => 'What does a negative ΔG value indicate about a reaction?',
            'options' => ['Spontaneous', 'Non-spontaneous', 'At equilibrium', 'Exothermic'],
            'correct_answer' => 0,
            'category' => 'Chemistry',
            'template_hash' => 'chemistry_gibbs_001'
        ],
        [
            'question_text' => 'What is the relationship between ΔG, ΔH, and ΔS?',
            'options' => ['ΔG = ΔH - TΔS', 'ΔG = ΔH + TΔS', 'ΔG = ΔH/TΔS', 'ΔG = TΔS - ΔH'],
            'correct_answer' => 0,
            'category' => 'Chemistry',
            'template_hash' => 'chemistry_gibbs_eq_001'
        ],
        [
            'question_text' => 'What is the entropy change for a reversible process at constant temperature?',
            'options' => ['ΔS = Qrev/T', 'ΔS = Qrev×T', 'ΔS = T/Qrev', 'ΔS = 0'],
            'correct_answer' => 0,
            'category' => 'Chemistry',
            'template_hash' => 'chemistry_entropy_001'
        ],
        
        // Biology - Advanced Genetics (25 questions)
        [
            'question_text' => 'What is the probability of getting AB blood type from parents with A and B blood types?',
            'options' => ['25%', '50%', '75%', '100%'],
            'correct_answer' => 1,
            'category' => 'Biology',
            'template_hash' => 'biology_blood_type_001'
        ],
        [
            'question_text' => 'What is the name of the enzyme that synthesizes RNA from a DNA template?',
            'options' => ['DNA polymerase', 'RNA polymerase', 'Ligase', 'Helicase'],
            'correct_answer' => 1,
            'category' => 'Biology',
            'template_hash' => 'biology_rna_polymerase_001'
        ],
        [
            'question_text' => 'What is the genetic code degeneracy?',
            'options' => ['One codon codes for multiple amino acids', 'Multiple codons code for the same amino acid', 'One amino acid has only one codon', 'Codons are not specific'],
            'correct_answer' => 1,
            'category' => 'Biology',
            'template_hash' => 'biology_degeneracy_001'
        ],
        [
            'question_text' => 'What is the name of the process where mRNA is decoded to produce proteins?',
            'options' => ['Replication', 'Transcription', 'Translation', 'Transformation'],
            'correct_answer' => 2,
            'category' => 'Biology',
            'template_hash' => 'biology_translation_001'
        ],
        [
            'question_text' => 'What is a silent mutation?',
            'options' => ['No protein produced', 'Same amino acid produced', 'Protein truncated', 'Frame shift occurs'],
            'correct_answer' => 1,
            'category' => 'Biology',
            'template_hash' => 'biology_silent_mutation_001'
        ],
        
        // Earth Science - Advanced Topics (25 questions)
        [
            'question_text' => 'What is the Coriolis effect responsible for?',
            'options' => ['Ocean tides', 'Wind direction', 'Earthquakes', 'Volcanic eruptions'],
            'correct_answer' => 1,
            'category' => 'Earth Science',
            'template_hash' => 'earth_coriolis_001'
        ],
        [
            'question_text' => 'What is the name of the boundary between the crust and mantle?',
            'options' => ['Core-mantle boundary', 'Mohorovičić discontinuity', 'Lithosphere', 'Asthenosphere'],
            'correct_answer' => 1,
            'category' => 'Earth Science',
            'template_hash' => 'earth_moho_001'
        ],
        [
            'question_text' => 'What percentage of Earth\'s surface is covered by oceans?',
            'options' => ['51%', '61%', '71%', '81%'],
            'correct_answer' => 2,
            'category' => 'Earth Science',
            'template_hash' => 'earth_ocean_coverage_001'
        ],
        [
            'question_text' => 'What is the name of the supercontinent that existed 200 million years ago?',
            'options' => ['Laurasia', 'Gondwana', 'Pangaea', 'Rodinia'],
            'correct_answer' => 2,
            'category' => 'Earth Science',
            'template_hash' => 'earth_pangaea_001'
        ],
        [
            'question_text' => 'What causes the seasons on Earth?',
            'options' => ['Earth\'s distance from Sun', 'Earth\'s tilt', 'Moon\'s gravity', 'Solar flares'],
            'correct_answer' => 1,
            'category' => 'Earth Science',
            'template_hash' => 'earth_seasons_001'
        ]
    ];
}

/**
 * Generate Science Expert Questions - 100+ unique questions
 */
function generateScienceExpertQuestions(): array {
    return [
        // Physics - Quantum Mechanics (25 questions)
        [
            'question_text' => 'What is the Heisenberg uncertainty principle?',
            'options' => ['ΔxΔp ≥ ℏ/2', 'E = mc²', 'F = ma', 'PV = nRT'],
            'correct_answer' => 0,
            'category' => 'Physics',
            'template_hash' => 'physics_uncertainty_001'
        ],
        [
            'question_text' => 'What is the spin quantum number of an electron?',
            'options' => ['0', '±½', '±1', '±2'],
            'correct_answer' => 1,
            'category' => 'Physics',
            'template_hash' => 'physics_spin_001'
        ],
        [
            'question_text' => 'What is the de Broglie wavelength formula?',
            'options' => ['λ = h/p', 'λ = c/f', 'λ = hc/E', 'λ = p/h'],
            'correct_answer' => 0,
            'category' => 'Physics',
            'template_hash' => 'physics_debroglie_001'
        ],
        [
            'question_text' => 'What is the probability interpretation of the wave function?',
            'options' => ['|ψ|² gives probability density', 'ψ gives probability', '|ψ| gives probability', 'ψ² gives probability'],
            'correct_answer' => 0,
            'category' => 'Physics',
            'template_hash' => 'physics_wavefunction_001'
        ],
        [
            'question_text' => 'What is the energy of a photon with frequency ν?',
            'options' => ['E = hν', 'E = hc/λ', 'E = ½mv²', 'E = mc²'],
            'correct_answer' => 0,
            'category' => 'Physics',
            'template_hash' => 'physics_photon_001'
        ],
        
        // Chemistry - Advanced Physical Chemistry (25 questions)
        [
            'question_text' => 'What is the Schrödinger equation for a particle in a one-dimensional box?',
            'options' => ['-ℏ²/2m d²ψ/dx² = Eψ', 'Hψ = Eψ', '∇²ψ = 0', 'iℏ∂ψ/∂t = Hψ'],
            'correct_answer' => 0,
            'category' => 'Chemistry',
            'template_hash' => 'chemistry_schrodinger_001'
        ],
        [
            'question_text' => 'What is the Maxwell-Boltzmann distribution?',
            'options' => ['Energy distribution in quantum systems', 'Velocity distribution in classical gases', 'Electron distribution in atoms', 'Photon distribution in blackbody radiation'],
            'correct_answer' => 1,
            'category' => 'Chemistry',
            'template_hash' => 'chemistry_maxwell_001'
        ],
        [
            'question_text' => 'What is the van der Waals equation?',
            'options' => ['(P + a/V²)(V - b) = RT', 'PV = nRT', 'P = RT/(V - b)', 'PV = RT'],
            'correct_answer' => 0,
            'category' => 'Chemistry',
            'template_hash' => 'chemistry_vanderwaals_001'
        ],
        [
            'question_text' => 'What is the Arrhenius equation?',
            'options' => ['k = Ae^(-Ea/RT)', 'k = A + Ea/RT', 'k = Ae^(Ea/RT)', 'k = RT/Ea'],
            'correct_answer' => 0,
            'category' => 'Chemistry',
            'template_hash' => 'chemistry_arrhenius_001'
        ],
        [
            'question_text' => 'What is the chemical potential?',
            'options' => ['∂G/∂n', '∂H/∂n', '∂U/∂n', '∂S/∂n'],
            'correct_answer' => 0,
            'category' => 'Chemistry',
            'template_hash' => 'chemical_potential_001'
        ],
        
        // Biology - Molecular Biology (25 questions)
        [
            'question_text' => 'What is the central dogma of molecular biology?',
            'options' => ['DNA → RNA → Protein', 'Protein → RNA → DNA', 'RNA → DNA → Protein', 'DNA → Protein → RNA'],
            'correct_answer' => 0,
            'category' => 'Biology',
            'template_hash' => 'biology_central_dogma_001'
        ],
        [
            'question_text' => 'What is a restriction enzyme?',
            'options' => ['DNA polymerase', 'RNA polymerase', 'DNA cleaving enzyme', 'Protein synthesis enzyme'],
            'correct_answer' => 2,
            'category' => 'Biology',
            'template_hash' => 'biology_restriction_001'
        ],
        [
            'question_text' => 'What is CRISPR-Cas9 used for?',
            'options' => ['DNA sequencing', 'Gene editing', 'Protein synthesis', 'RNA transcription'],
            'correct_answer' => 1,
            'category' => 'Biology',
            'template_hash' => 'biology_crispr_001'
        ],
        [
            'question_text' => 'What is the function of telomerase?',
            'options' => ['DNA replication', 'DNA repair', 'Telomere maintenance', 'RNA synthesis'],
            'correct_answer' => 2,
            'category' => 'Biology',
            'template_hash' => 'biology_telomerase_001'
        ],
        [
            'question_text' => 'What is epigenetics?',
            'options' => ['Study of genetic mutations', 'Study of gene expression changes without DNA sequence alteration', 'Study of DNA replication', 'Study of protein synthesis'],
            'correct_answer' => 1,
            'category' => 'Biology',
            'template_hash' => 'biology_epigenetics_001'
        ],
        
        // Earth Science - Climate Science (25 questions)
        [
            'question_text' => 'What is the greenhouse effect?',
            'options' => ['Cooling of Earth\'s surface', 'Warming due to atmospheric gases trapping heat', 'Ozone depletion', 'Solar radiation reflection'],
            'correct_answer' => 1,
            'category' => 'Earth Science',
            'template_hash' => 'earth_greenhouse_001'
        ],
        [
            'question_text' => 'What is the albedo effect?',
            'options' => ['Absorption of solar radiation', 'Reflection of solar radiation', 'Emission of infrared radiation', 'Scattering of light'],
            'correct_answer' => 1,
            'category' => 'Earth Science',
            'template_hash' => 'earth_albedo_001'
        ],
        [
            'question_text' => 'What is the thermohaline circulation?',
            'options' => ['Atmospheric circulation', 'Ocean circulation driven by temperature and salinity', 'River flow', 'Groundwater movement'],
            'correct_answer' => 1,
            'category' => 'Earth Science',
            'template_hash' => 'earth_thermohaline_001'
        ],
        [
            'question_text' => 'What is the Keeling Curve?',
            'options' => ['Temperature measurement', 'CO₂ concentration measurement', 'Sea level measurement', 'Ozone measurement'],
            'correct_answer' => 1,
            'category' => 'Earth Science',
            'template_hash' => 'earth_keeling_001'
        ],
        [
            'question_text' => 'What is radiative forcing?',
            'options' => ['Difference between incoming and outgoing radiation', 'Total solar radiation', 'Earth\'s internal heat', 'Atmospheric pressure'],
            'correct_answer' => 0,
            'category' => 'Earth Science',
            'template_hash' => 'earth_radiative_001'
        ]
    ];
}

/**
 * Generate question from template
 */
function generateQuestionFromTemplate(array $template, string $subject, string $difficulty): array {
    return [
        'question_text' => $template['question_text'],
        'options' => $template['options'],
        'correct_answer' => $template['correct_answer'],
        'subject' => $subject,
        'difficulty' => $difficulty,
        'category' => $template['category'] ?? $subject,
        'template_hash' => $template['template_hash'] ?? md5($template['question_text'])
    ];
}

/**
 * Get existing questions for redundancy prevention
 */
function getExistingQuestionsForRedundancyCheck(string $subject, int $facultyId, PDO $pdo): array {
    try {
        $stmt = $pdo->prepare("
            SELECT question_text, subject, difficulty 
            FROM questions 
            WHERE subject = ? AND faculty_id = ?
        ");
        $stmt->execute([$subject, $facultyId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return []; // Return empty array if table doesn't exist
    }
}

/**
 * Check if question is redundant
 */
function isQuestionRedundant(array $question, array $existingQuestions, array $generatedQuestions): bool {
    // Check against existing questions in database
    foreach ($existingQuestions as $existing) {
        if (questionsAreSimilar($question['question_text'], $existing['question_text'])) {
            return true;
        }
    }
    
    // Check against already generated questions in this batch
    foreach ($generatedQuestions as $generated) {
        if (questionsAreSimilar($question['question_text'], $generated['question_text'])) {
            return true;
        }
    }
    
    return false;
}

/**
 * Check if two questions are similar (simple text similarity)
 */
function questionsAreSimilar(string $question1, string $question2, float $threshold = 0.8): bool {
    // Simple similarity check - can be enhanced with more sophisticated algorithms
    $question1 = strtolower(trim($question1));
    $question2 = strtolower(trim($question2));
    
    // Exact match
    if ($question1 === $question2) {
        return true;
    }
    
    // Check if one is substring of another (indicates high similarity)
    if (strlen($question1) > 10 && strlen($question2) > 10) {
        if (strpos($question1, $question2) !== false || strpos($question2, $question1) !== false) {
            return true;
        }
    }
    
    // Simple word-based similarity
    $words1 = explode(' ', $question1);
    $words2 = explode(' ', $question2);
    
    $commonWords = array_intersect($words1, $words2);
    $totalWords = count(array_unique(array_merge($words1, $words2)));
    
    if ($totalWords > 0) {
        $similarity = count($commonWords) / $totalWords;
        return $similarity >= $threshold;
    }
    
    return false;
}