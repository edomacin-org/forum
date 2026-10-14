-- Demo threads with realistic farming topics.
-- Crop Farming gets more than 20 threads so the board list has a second page.
-- threads has no unique column, so idempotency is checked by title.

INSERT INTO threads (board_id, user_id, title, body, is_pinned, is_locked, created_at, last_activity_at)
SELECT
  (SELECT id FROM boards WHERE slug = t.board_slug),
  (SELECT id FROM users WHERE username = t.username),
  t.title,
  t.body,
  t.is_pinned,
  t.is_locked,
  now() - t.hours_ago * interval '1 hour',
  now() - t.hours_ago * interval '1 hour'
FROM (
  VALUES
    -- Crop Farming
    ('crop-farming', 'demo_moderator', 'Board rules: read before posting',
     'Please include your region, crop, and growth stage when you ask for help. Photos of the field and of single plants make diagnosis much easier. Do not post product advertisements here, use the Classifieds board instead.',
     TRUE, FALSE, 720),
    ('crop-farming', 'demo_user', 'Yellow stripes on young corn leaves after heavy rain',
     'Corn is at V4-V5. After a week of rain, the lower leaves show yellow stripes between the veins. Soil is heavy clay, pH around 7.8. Is this zinc deficiency or just cold, wet soil? Should I spray foliar zinc now or wait for warmer days?',
     FALSE, FALSE, 2),
    ('crop-farming', 'demo_user', 'Best sowing date for winter wheat this autumn',
     'Last year I sowed on October 5 and got a lot of aphids and early lodging. Neighbours say the second half of October is safer. What dates are you planning, and do you adjust the seed rate when sowing later?',
     FALSE, FALSE, 5),
    ('crop-farming', 'demo_admin', 'Sunflower downy mildew: resistant hybrids worth it?',
     'I lost about 15% of plants to downy mildew two years in a row. Resistant hybrids cost more per unit. Has anyone compared yields of resistant hybrids against seed treatment alone?',
     FALSE, FALSE, 9),
    ('crop-farming', 'demo_user', 'Soybean pods not filling in August heat',
     'Pods formed well, but many stay flat. We had 12 days above 35 °C and no rain. Is there anything to do this late, or is the damage already done? Irrigation is not an option on this field.',
     FALSE, FALSE, 14),
    ('crop-farming', 'demo_moderator', 'No-till corn after wheat: experiences?',
     'I want to try no-till corn after wheat to save fuel and keep moisture. Worried about residue, slugs, and a cold seedbed in spring. Which planter setup are you using, and did yields drop in the first years?',
     FALSE, FALSE, 20),
    ('crop-farming', 'demo_user', 'How much nitrogen before sowing corn?',
     'Previous crop was wheat with straw incorporated. Soil test shows 25 kg/ha mineral N. Target yield is 10 t/ha. How much N do you put before sowing and how much in top dressing?',
     FALSE, FALSE, 26),
    ('crop-farming', 'demo_admin', 'Wheat lodging after the storm, harvest tips',
     'Half of the field is flat after wind and hail. Grain is almost ripe. Any tips for harvesting lodged wheat with a standard header? Should I harvest against the direction of lodging?',
     FALSE, FALSE, 33),
    ('crop-farming', 'demo_user', 'Weeds resistant to glyphosate in the stubble',
     'Horseweed (Conyza) survives the full dose of glyphosate in my wheat stubble. What did you mix with it, or did you switch to tillage?',
     FALSE, FALSE, 41),
    ('crop-farming', 'demo_user', 'Cover crop mix before spring corn',
     'Planning a mix of vetch, oats, and radish after wheat harvest. When do you terminate it before corn, and do you see a nitrogen benefit or just better soil structure?',
     FALSE, FALSE, 50),
    ('crop-farming', 'demo_moderator', 'Rapeseed flea beetle damage in September',
     'Seedlings at 2 leaves have many small holes. Seed was treated. Is it worth spraying at this stage or will the crop outgrow the damage?',
     FALSE, FALSE, 58),
    ('crop-farming', 'demo_user', 'Corn moisture at harvest: when to start?',
     'Grain moisture is 28% now. Drying costs are high this year. Do you wait for 22% and risk stalk lodging, or start earlier and pay for drying?',
     FALSE, FALSE, 67),
    ('crop-farming', 'demo_admin', 'Sugar beet cercospora, how many sprays?',
     'Leaf spot appeared in mid July. I sprayed twice, and it is spreading again. How many fungicide passes are normal in a wet year, and which active ingredients do you rotate?',
     FALSE, FALSE, 75),
    ('crop-farming', 'demo_user', 'Barley turning yellow in patches in March',
     'Winter barley has yellow patches in lower parts of the field where water stood in February. Is this nitrogen loss or root damage? Should I top dress earlier?',
     FALSE, FALSE, 84),
    ('crop-farming', 'demo_user', 'Soil compaction from harvest in wet conditions',
     'We harvested corn in mud last autumn and now the tracks are visible in the wheat. Is deep loosening worth it, or will frost and roots fix it over time?',
     FALSE, FALSE, 96),
    ('crop-farming', 'demo_moderator', 'Seed rate for soybeans in 45 cm rows',
     'Switching from 70 cm to 45 cm rows. Do you keep the same number of seeds per hectare or increase it? Variety is early maturity group 0.',
     FALSE, FALSE, 108),
    ('crop-farming', 'demo_user', 'Wireworms in corn after grassland',
     'Ploughed an old meadow last year and planted corn. Many plants are dying at emergence, and I found wireworms in the soil. Is it too late to do anything this season?',
     FALSE, FALSE, 120),
    ('crop-farming', 'demo_admin', 'Is liming worth it on acidic fields?',
     'Soil pH is 5.2 on part of the farm. Lime prices went up. How much did you apply, how often, and did you see a yield difference in wheat or corn?',
     FALSE, FALSE, 135),
    ('crop-farming', 'demo_user', 'Fusarium in wheat: spray at flowering?',
     'Wet weather is forecast during flowering. Is a fungicide at full flowering worth the cost, and how do you time it when rain does not stop?',
     FALSE, FALSE, 150),
    ('crop-farming', 'demo_user', 'Sunflower plants falling over before harvest',
     'Stems break about 20 cm above ground. Inside they are hollow and grey. Is this stem rot, and can I still harvest normally?',
     FALSE, FALSE, 168),
    ('crop-farming', 'demo_moderator', 'Crop rotation on a small farm with 20 ha',
     'Currently corn, wheat, sunflower. I want to add a legume for soil and to break the disease cycle. Soybeans or peas, and is there a market nearby?',
     FALSE, FALSE, 190),
    ('crop-farming', 'demo_user', 'Herbicide damage on corn after rain',
     'Applied pre-emergence herbicide, then had 40 mm of rain. Corn leaves are now twisted and white at the edges. Will it recover?',
     FALSE, FALSE, 215),
    ('crop-farming', 'demo_admin', 'Storing grain on the farm: silo bags or bins?',
     'Prices are low at harvest, so I want to store about 200 t of wheat for a few months. Has anyone used silo bags? Problems with rodents or moisture?',
     FALSE, FALSE, 240),
    ('crop-farming', 'demo_moderator', 'Old seed treatment discussion (closed)',
     'This discussion is closed because it went off topic. Please open a new thread with your specific question about seed treatment.',
     FALSE, TRUE, 400),

    -- Tractors & Machinery
    ('tractors-machinery', 'demo_user', 'Tractor loses power under load, black smoke',
     'Engine runs fine at idle, but under ploughing load it loses power and gives black smoke. Air filter is new. Could it be the turbo or the injectors?',
     FALSE, FALSE, 7),
    ('tractors-machinery', 'demo_admin', 'Hydraulics slow when the oil is warm',
     'The three-point linkage lifts slowly after an hour of work. Oil level is correct. Is this the pump wearing out or the wrong oil type?',
     FALSE, FALSE, 30),

    -- Fruit, Vegetables & Greenhouses
    ('fruit-vegetables-greenhouses', 'demo_user', 'Tomato leaves curling in the greenhouse',
     'Upper leaves are rolling inward, but there are no spots. Day temperature reaches 38 °C. Is this heat stress or a virus?',
     FALSE, FALSE, 12),
    ('fruit-vegetables-greenhouses', 'demo_moderator', 'Apple scab spray program for a small orchard',
     'I have 300 apple trees, mostly older varieties. Scab was bad last spring. When do you start spraying and how often?',
     FALSE, FALSE, 60),

    -- Livestock & Animal Husbandry
    ('livestock-animal-husbandry', 'demo_user', 'Calves with diarrhea in the first week',
     'Three calves had scours this month, all in the first 5 days. Colostrum was given within 2 hours. What else should I check?',
     FALSE, FALSE, 18),

    -- Market Prices & Trading
    ('market-prices-trading', 'demo_admin', 'Wheat purchase prices this harvest',
     'Buyers in my area offer low prices for wheat with 12.5% protein. What are you getting, and are you selling now or storing?',
     FALSE, FALSE, 4),

    -- Weather & Field Conditions
    ('weather-field-conditions', 'demo_user', 'Late frost damage on early sown corn',
     'Frost last night, -2 °C at ground level. Corn is at V2 and leaves are black. Will the plants recover from the growing point?',
     FALSE, FALSE, 22)
) AS t (board_slug, username, title, body, is_pinned, is_locked, hours_ago)
WHERE NOT EXISTS (
  SELECT 1 FROM threads WHERE threads.title = t.title
);
