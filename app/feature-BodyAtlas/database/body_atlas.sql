-- =====================================================================
-- Saha+ – Interactive Body Atlas module : database script
-- Import this file in phpMyAdmin (or: mysql -u root < body_atlas.sql).
-- It creates the database `saha_plus` if needed, then (re)creates the
-- two linked tables of the module: `organ` (1) ---- (0..*) `symptom`.
-- =====================================================================
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS saha_plus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE saha_plus;

DROP TABLE IF EXISTS symptom_check;
DROP TABLE IF EXISTS symptom;
DROP TABLE IF EXISTS organ;

-- ---------------------------------------------------------------------
-- Organ (1) ---- (0..*) Symptom
-- ---------------------------------------------------------------------
CREATE TABLE organ (
    id              INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    slug            VARCHAR(60)       NOT NULL,
    name            VARCHAR(60)       NOT NULL,
    `system`        ENUM('vital', 'muscular', 'nervous') NOT NULL,
    description     TEXT              NOT NULL,
    `function`      TEXT              NOT NULL,
    vitals          TEXT              NOT NULL,
    prevention_tips TEXT              NOT NULL,
    red_flags       TEXT              NOT NULL,
    specialty       VARCHAR(60)       NOT NULL,
    image           VARCHAR(200)      NOT NULL DEFAULT '',
    hotspot_x       SMALLINT UNSIGNED NOT NULL DEFAULT 150,
    hotspot_y       SMALLINT UNSIGNED NOT NULL DEFAULT 300,
    PRIMARY KEY (id),
    UNIQUE KEY uq_organ_slug (slug),
    UNIQUE KEY uq_organ_name (name),
    KEY idx_organ_system (`system`),
    CONSTRAINT chk_organ_hotspot CHECK (hotspot_x <= 300 AND hotspot_y <= 600)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE symptom (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(80)  NOT NULL,
    description TEXT         NOT NULL,
    severity    ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'low',
    organ_id    INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_symptom_organ_name (organ_id, name),
    KEY idx_symptom_severity (severity),
    -- RESTRICT: an organ that still has symptoms cannot be deleted by mistake.
    CONSTRAINT fk_symptom_organ FOREIGN KEY (organ_id) REFERENCES organ (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Seed data: 8 organs
-- ---------------------------------------------------------------------
INSERT INTO organ (id, slug, name, `system`, description, `function`, vitals, prevention_tips, red_flags, specialty, image, hotspot_x, hotspot_y) VALUES
(1, 'brain', 'Brain', 'nervous',
 'The control center of the body, made of billions of nerve cells.',
 'Controls thoughts, memory, emotions, movement and the work of every other organ.',
 'Sleep: 7–9 h / night\nBlood pressure: < 120/80 mmHg',
 'Sleep at regular hours\nStay physically active\nProtect your head (helmet, seatbelt)\nKeep learning new things',
 'Sudden weakness or numbness on one side of the face or body\nSudden trouble speaking or understanding\nWorst headache of your life\nSeizure or loss of consciousness',
 'Neurology', '', 150, 42),

(2, 'heart', 'Heart', 'vital',
 'A muscular pump about the size of a fist, located in the middle of the chest.',
 'Pumps blood through the body, delivering oxygen and nutrients to every cell.',
 'Resting heart rate: 60–100 BPM\nBlood pressure: < 120/80 mmHg\nCholesterol (LDL): < 100 mg/dL',
 'Walk at least 30 minutes a day\nLimit salt and fried food\nDo not smoke\nCheck your blood pressure regularly',
 'Chest pain or pressure lasting more than a few minutes\nPain spreading to the arm, jaw or back\nSudden shortness of breath\nFainting',
 'Cardiology', '', 166, 180),

(3, 'lungs', 'Lungs', 'vital',
 'Two spongy organs in the chest that fill with air at every breath.',
 'Bring oxygen into the blood and remove carbon dioxide.',
 'Breathing rate: 12–20 / min\nOxygen saturation (SpO2): 95–100 %',
 'Avoid tobacco and second-hand smoke\nExercise to strengthen breathing\nAir your home every day\nGet vaccinated against flu',
 'Severe difficulty breathing\nBlue lips or fingertips\nCoughing up blood\nChest pain when breathing',
 'Pulmonology', '', 122, 168),

(4, 'stomach', 'Stomach', 'vital',
 'A J-shaped organ in the upper abdomen, part of the digestive system.',
 'Stores and breaks down food using acid and enzymes.',
 'Digestion time: 2–5 h\nMeals: 3 regular meals / day',
 'Eat slowly and at regular times\nLimit spicy food, coffee and alcohol\nDo not lie down right after eating\nDrink enough water',
 'Vomiting blood or "coffee grounds"\nBlack, tarry stools\nSudden severe abdominal pain\nUnexplained weight loss',
 'Gastroenterology', '', 172, 238),

(5, 'liver', 'Liver', 'vital',
 'The largest internal organ, on the right side of the upper abdomen.',
 'Filters toxins from the blood, produces bile and stores energy.',
 'ALT (liver enzyme): 7–56 U/L\nBilirubin: 0.1–1.2 mg/dL',
 'Limit alcohol\nKeep a healthy weight\nGet vaccinated against hepatitis B\nAvoid unnecessary medication',
 'Yellow skin or eyes (jaundice)\nSwollen abdomen\nDark urine and pale stools\nConfusion or extreme drowsiness',
 'Hepatology', '', 128, 232),

(6, 'kidneys', 'Kidneys', 'vital',
 'Two bean-shaped organs in the lower back, on each side of the spine.',
 'Filter the blood, remove waste through urine and balance body fluids.',
 'Water intake: 1.5–2 L / day\nCreatinine: 0.6–1.2 mg/dL',
 'Drink water regularly\nLimit salt\nControl blood pressure and blood sugar\nAvoid overusing painkillers',
 'Blood in the urine\nVery little or no urine\nSevere pain in the side or lower back\nSwelling of legs and face',
 'Nephrology', '', 150, 278),

(7, 'eyes', 'Eyes', 'nervous',
 'Sensory organs that capture light and send images to the brain.',
 'Allow vision: focus, colors, depth and movement.',
 'Visual acuity: 10/10\nEye pressure: 10–21 mmHg',
 'Take breaks from screens (20-20-20 rule)\nWear sunglasses in strong sun\nHave an eye exam every 1–2 years\nEat fruits and vegetables',
 'Sudden loss of vision\nFlashes of light or a curtain over vision\nSevere eye pain with redness\nChemical splash in the eye',
 'Ophthalmology', '', 150, 70),

(8, 'joints', 'Joints & Muscles', 'muscular',
 'The musculoskeletal system: bones, joints and the muscles that move them.',
 'Supports the body, protects organs and allows every movement.',
 'Physical activity: 150 min / week\nVitamin D: 30–100 ng/mL',
 'Warm up before sport\nKeep a good posture at your desk\nLift heavy objects with your legs\nEat calcium-rich food',
 'Joint that looks deformed after a fall\nUnable to put weight on a leg\nHot, red and swollen joint with fever\nNumbness after a back injury',
 'Orthopedics', '', 128, 462);

-- ---------------------------------------------------------------------
-- Seed data: 27 symptoms linked to their organ (organ_id FK)
-- ---------------------------------------------------------------------
INSERT INTO symptom (id, organ_id, name, description, severity) VALUES
( 1, 1, 'Headache',            'Pain or pressure in the head.',                        'low'),
( 2, 1, 'Dizziness',           'Feeling light-headed or that the room is spinning.',   'medium'),
( 3, 1, 'Memory problems',     'Forgetting recent events more than usual.',            'medium'),
( 4, 1, 'Sudden confusion',    'Difficulty thinking clearly that appears suddenly.',   'high'),
( 5, 2, 'Chest tightness',     'A feeling of pressure or squeezing in the chest.',     'high'),
( 6, 2, 'Palpitations',        'Feeling your heart beating fast or irregularly.',      'medium'),
( 7, 2, 'Shortness of breath', 'Breathlessness during light effort or at rest.',       'high'),
( 8, 2, 'Swollen ankles',      'Fluid building up in the lower legs.',                 'medium'),
( 9, 3, 'Persistent cough',    'A cough lasting more than three weeks.',               'medium'),
(10, 3, 'Wheezing',            'A whistling sound when breathing.',                    'medium'),
(11, 3, 'Shortness of breath', 'Feeling you cannot get enough air.',                   'high'),
(12, 4, 'Heartburn',           'Burning feeling behind the breastbone after meals.',   'low'),
(13, 4, 'Bloating',            'A full, tight feeling in the abdomen.',                'low'),
(14, 4, 'Nausea',              'Feeling like you need to vomit.',                      'medium'),
(15, 5, 'Fatigue',             'Tiredness that does not go away with rest.',           'low'),
(16, 5, 'Yellow skin',         'Yellowing of the skin or the white of the eyes.',      'high'),
(17, 5, 'Upper-right pain',    'Pain under the ribs on the right side.',               'medium'),
(18, 6, 'Frequent urination',  'Needing to urinate more often than usual.',            'low'),
(19, 6, 'Lower back pain',     'Pain on one side of the lower back.',                  'medium'),
(20, 6, 'Foamy urine',         'Urine with persistent bubbles.',                       'medium'),
(21, 7, 'Blurred vision',      'Difficulty seeing sharp details.',                     'medium'),
(22, 7, 'Red eyes',            'Redness with itching or discharge.',                   'low'),
(23, 7, 'Eye strain',          'Tired, dry eyes after screen use.',                    'low'),
(24, 8, 'Joint pain',          'Pain in a joint during movement or at rest.',          'low'),
(25, 8, 'Stiffness',           'Difficulty moving a joint, often in the morning.',     'low'),
(26, 8, 'Muscle cramps',       'Sudden painful tightening of a muscle.',               'low'),
(27, 8, 'Swollen joint',       'A joint that is swollen, warm or red.',                'medium');



-- ---------------------------------------------------------------------
-- Clinical Triage Checks (Advanced Business Feature: persistent triage & analytics)
-- ---------------------------------------------------------------------
CREATE TABLE symptom_check (
    id            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    organ_id      INT UNSIGNED     NOT NULL,
    user_id       INT UNSIGNED     NULL,
    symptom_ids   VARCHAR(255)     NOT NULL,
    symptom_count TINYINT UNSIGNED NOT NULL DEFAULT 1,
    triage_level  ENUM('self_care', 'consult', 'urgent') NOT NULL DEFAULT 'self_care',
    created_at    TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_check_organ (organ_id),
    KEY idx_check_triage (triage_level),
    KEY idx_check_created (created_at),
    CONSTRAINT fk_check_organ FOREIGN KEY (organ_id) REFERENCES organ (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO symptom_check (organ_id, user_id, symptom_ids, symptom_count, triage_level) VALUES
(2, NULL, '[5,7]',   2, 'urgent'),
(2, NULL, '[6]',     1, 'consult'),
(3, NULL, '[9,10]',  2, 'consult'),
(3, NULL, '[11]',    1, 'urgent'),
(1, NULL, '[1]',     1, 'self_care'),
(1, NULL, '[2,3]',   2, 'consult'),
(4, NULL, '[12,13]', 2, 'self_care'),
(8, NULL, '[24,25]', 2, 'self_care');
