-- Demo replies for the threads from 002_demo_threads.sql.
-- Most threads get a few replies, a few stay empty, and the grain storage thread
-- gets more than 20 so the reply list has a second page.
-- replies has no unique column, so idempotency is checked by thread and body.

INSERT INTO replies (thread_id, user_id, body, created_at)
SELECT
  (SELECT id FROM threads WHERE title = r.thread_title),
  (SELECT id FROM users WHERE username = r.username),
  r.body,
  now() - r.hours_ago * interval '1 hour'
FROM (
  VALUES
    -- Crop Farming
    ('Board rules: read before posting', 'demo_user',
     'Thanks, this helps. Is it fine to post photos taken with a phone, or do they need to be higher quality?', 700),
    ('Board rules: read before posting', 'demo_moderator',
     'Phone photos are fine. Just make sure the leaf or the problem area is in focus and there is enough daylight.', 698),

    ('Yellow stripes on young corn leaves after heavy rain', 'demo_moderator',
     'At pH 7.8 on clay, zinc deficiency is very likely. Cold, wet soil makes it worse because roots take up less. If the new leaves also come out striped, spray zinc.', 1.5),
    ('Yellow stripes on young corn leaves after heavy rain', 'demo_admin',
     'I had the same last year. I waited three warm days and the new leaves were green again. Check the newest leaf before spending money on a spray.', 1),

    ('Best sowing date for winter wheat this autumn', 'demo_admin',
     'I plan October 15 to 25. Aphids carry the yellow dwarf virus, and early sowing gives them more warm days in the crop.', 4),
    ('Best sowing date for winter wheat this autumn', 'demo_moderator',
     'When I sow after October 20, I add about 10% to the seed rate because tillering is weaker.', 3),
    ('Best sowing date for winter wheat this autumn', 'demo_user',
     'Thanks both. I will aim for October 18 and raise the seed rate a little.', 2),

    ('Sunflower downy mildew: resistant hybrids worth it?', 'demo_user',
     'Resistant hybrids paid off for me after one bad year. Seed treatment alone did not stop the infection in a wet May.', 7),
    ('Sunflower downy mildew: resistant hybrids worth it?', 'demo_moderator',
     'Also check your rotation. Sunflower on the same field more often than every 4 to 5 years keeps the spores in the soil.', 5),

    ('Soybean pods not filling in August heat', 'demo_admin',
     'Heat above 35 °C during pod fill causes flower and pod drop. Irrigation is the only real fix. Foliar products did nothing for me.', 12),
    ('Soybean pods not filling in August heat', 'demo_moderator',
     'Check for stink bugs too. They suck the seeds and the pods stay flat even when the plant looks healthy.', 10),
    ('Soybean pods not filling in August heat', 'demo_user',
     'Found stink bugs on the field edge. Thanks, I would never have looked for them.', 8),

    ('No-till corn after wheat: experiences?', 'demo_user',
     'Third year of no-till here. The first year yields dropped about 10%, then they came back as the soil structure improved.', 18),
    ('No-till corn after wheat: experiences?', 'demo_admin',
     'The key for me was a row cleaner on the planter. Without it, wheat straw in the seed row caused uneven emergence.', 15),
    ('No-till corn after wheat: experiences?', 'demo_moderator',
     'Good point. Did you change anything with nitrogen? I heard you need more in the first years.', 13),
    ('No-till corn after wheat: experiences?', 'demo_admin',
     'Yes, about 20 kg/ha more N at sowing for the first two years. Straw breakdown ties up nitrogen.', 11),

    ('How much nitrogen before sowing corn?', 'demo_moderator',
     'Do a soil test first. I put about a third of the total N before sowing and the rest at V4 to V6.', 24),
    ('How much nitrogen before sowing corn?', 'demo_admin',
     'On heavy soil I put all of it before sowing, because I often cannot get into the field later in spring.', 22),
    ('How much nitrogen before sowing corn?', 'demo_user',
     'Makes sense. My soil is lighter, so I will split it.', 20),

    ('Wheat lodging after the storm, harvest tips', 'demo_user',
     'Harvest against the direction the plants fell, and use crop lifters on the header. Drive slowly.', 30),
    ('Wheat lodging after the storm, harvest tips', 'demo_moderator',
     'Next year look at a growth regulator at stem extension. It saved my wheat in a similar storm.', 28),

    ('Weeds resistant to glyphosate in the stubble', 'demo_admin',
     'Which weed is it? Horseweed (Conyza) is the most common resistant one here.', 39),
    ('Weeds resistant to glyphosate in the stubble', 'demo_user',
     'Yes, it looks like horseweed. Plants are already 30 cm tall.', 37),
    ('Weeds resistant to glyphosate in the stubble', 'demo_admin',
     'At that height herbicides work poorly. A shallow disc pass is the safest option now, then treat early next season.', 35),

    ('Cover crop mix before spring corn', 'demo_moderator',
     'I use oats, phacelia and a little vetch. Oats and phacelia die in frost, so there is little residue in spring.', 45),
    ('Cover crop mix before spring corn', 'demo_admin',
     'Avoid too much vetch before corn. It is hard to kill in spring and can take a lot of water in a dry year.', 42),

    ('Rapeseed flea beetle damage in September', 'demo_user',
     'Spray only when more than a quarter of the leaf area is eaten. Strong young plants grow through the damage.', 55),
    ('Rapeseed flea beetle damage in September', 'demo_admin',
     'Sowing a few days earlier helped me. Plants were past the most sensitive stage when the beetles came.', 52),

    ('Corn moisture at harvest: when to start?', 'demo_admin',
     'I start at around 25%. Waiting for 20% saves on drying, but the risk of stalk lodging and rain grows.', 64),
    ('Corn moisture at harvest: when to start?', 'demo_moderator',
     'Depends on the drying price. Calculate it: the cost of drying a few points against the field losses from waiting.', 62),
    ('Corn moisture at harvest: when to start?', 'demo_user',
     'The local dryer charges a lot this year, so I will wait a week and check moisture again.', 60),
    ('Corn moisture at harvest: when to start?', 'demo_moderator',
     'Check the stalks too. If they break easily when you push the plant, do not wait any longer.', 58),

    ('Sugar beet cercospora, how many sprays?', 'demo_user',
     'Usually two or three in a warm summer. Change the active ingredient each time, resistance builds up fast.', 72),
    ('Sugar beet cercospora, how many sprays?', 'demo_moderator',
     'Start when you see the first spots on 5% of leaves. If you are late, you will need more sprays.', 70),

    ('Barley turning yellow in patches in March', 'demo_admin',
     'Patches often mean waterlogging. Do the patches match the low parts of the field?', 82),
    ('Barley turning yellow in patches in March', 'demo_user',
     'Yes, mostly in the lower parts where water stayed after the snow.', 80),
    ('Barley turning yellow in patches in March', 'demo_admin',
     'Then it is mostly lack of oxygen in the roots. A small dose of nitrogen once the soil dries will help it recover.', 78),

    ('Soil compaction from harvest in wet conditions', 'demo_admin',
     'Subsoil only when the soil is dry. Working wet soil only makes the compaction worse.', 92),
    ('Soil compaction from harvest in wet conditions', 'demo_moderator',
     'Lower tyre pressure helps a lot. Also keep the grain cart on the same tracks across the field.', 90),

    ('Wireworms in corn after grassland', 'demo_moderator',
     'Grassland is the classic case. Use a seed treatment with an insecticide for the first two years after breaking it.', 115),
    ('Wireworms in corn after grassland', 'demo_admin',
     'A higher seed rate also helps make up for lost plants.', 112),

    ('Is liming worth it on acidic fields?', 'demo_user',
     'On pH 5.2 it paid off for me in two seasons. Alfalfa and barley especially responded well.', 130),
    ('Is liming worth it on acidic fields?', 'demo_moderator',
     'Use a soil test to calculate the amount, and spread it a few months before sowing.', 128),
    ('Is liming worth it on acidic fields?', 'demo_admin',
     'Thanks. I will test this autumn and lime the worst fields first.', 125),

    ('Fusarium in wheat: spray at flowering?', 'demo_moderator',
     'Yes, the best time is when about half of the heads are flowering. A few days late and it works much worse.', 146),
    ('Fusarium in wheat: spray at flowering?', 'demo_admin',
     'Only if rain is forecast during flowering. In a dry May I skip it.', 144),

    ('Crop rotation on a small farm with 20 ha', 'demo_user',
     'I have 22 ha and rotate corn, wheat, soybean. Simple, and it keeps the weeds and diseases down.', 185),
    ('Crop rotation on a small farm with 20 ha', 'demo_admin',
     'Add a year of alfalfa or clover if you have animals. It does a lot for the soil.', 182),
    ('Crop rotation on a small farm with 20 ha', 'demo_moderator',
     'No animals, but I can sell the hay locally. Good idea.', 180),

    ('Herbicide damage on corn after rain', 'demo_admin',
     'Heavy rain right after a pre-emergence spray can wash the product into the seed zone. Plants usually grow out of it in two weeks.', 210),
    ('Herbicide damage on corn after rain', 'demo_moderator',
     'Agree. Only resow if the plant count drops a lot, otherwise just wait.', 207),

    ('Storing grain on the farm: silo bags or bins?', 'demo_user',
     'Silo bags are cheaper to start with. I used them for three years without problems.', 236),
    ('Storing grain on the farm: silo bags or bins?', 'demo_moderator',
     'Bins cost more, but they last for decades. Bags are a new cost every year.', 232),
    ('Storing grain on the farm: silo bags or bins?', 'demo_admin',
     'Good point. How do bags handle mice and birds?', 228),
    ('Storing grain on the farm: silo bags or bins?', 'demo_user',
     'You have to check them every week and patch every hole right away. Mice are the bigger problem.', 224),
    ('Storing grain on the farm: silo bags or bins?', 'demo_moderator',
     'Keep the area around the bags mowed and clean, and keep a fence against dogs and foxes.', 220),
    ('Storing grain on the farm: silo bags or bins?', 'demo_admin',
     'What moisture do you put the grain in at?', 210),
    ('Storing grain on the farm: silo bags or bins?', 'demo_user',
     'Wheat at 13% or lower, corn at 14%. Wetter grain will spoil in a bag.', 205),
    ('Storing grain on the farm: silo bags or bins?', 'demo_moderator',
     'With bins you can add aeration fans, so you have some room if the grain is a little wet.', 200),
    ('Storing grain on the farm: silo bags or bins?', 'demo_admin',
     'How much does a 500 t bin cost to build these days?', 190),
    ('Storing grain on the farm: silo bags or bins?', 'demo_moderator',
     'Ask local builders for offers. Prices change a lot from year to year, and the foundation is a big part of it.', 185),
    ('Storing grain on the farm: silo bags or bins?', 'demo_user',
     'Also count the loading equipment. Bags need a bagger and an extractor, bins need augers or elevators.', 175),
    ('Storing grain on the farm: silo bags or bins?', 'demo_admin',
     'Can the bagger be rented?', 170),
    ('Storing grain on the farm: silo bags or bins?', 'demo_user',
     'Here yes, a contractor does it per tonne. That is how I started.', 165),
    ('Storing grain on the farm: silo bags or bins?', 'demo_moderator',
     'Bins also need a permit in some places. Check with the local office before you plan anything.', 150),
    ('Storing grain on the farm: silo bags or bins?', 'demo_admin',
     'Good to know, I had not thought of that.', 140),
    ('Storing grain on the farm: silo bags or bins?', 'demo_user',
     'One more thing for bags: put them on flat, firm ground, not on a slope.', 130),
    ('Storing grain on the farm: silo bags or bins?', 'demo_moderator',
     'And write the date and the crop on each bag. After a few months they all look the same.', 120),
    ('Storing grain on the farm: silo bags or bins?', 'demo_admin',
     'Did anyone compare the quality of grain after six months in a bag and in a bin?', 100),
    ('Storing grain on the farm: silo bags or bins?', 'demo_user',
     'If the grain was dry, I saw no difference. The buyer did not complain either.', 90),
    ('Storing grain on the farm: silo bags or bins?', 'demo_moderator',
     'Same here. The problems start only when the bag is damaged or the grain went in wet.', 80),
    ('Storing grain on the farm: silo bags or bins?', 'demo_admin',
     'Thanks everyone. I will start with rented bags this year and decide on a bin later.', 60),
    ('Storing grain on the farm: silo bags or bins?', 'demo_user',
     'Good plan. Let us know how it goes after the first season.', 40),

    ('Old seed treatment discussion (closed)', 'demo_user',
     'Is the old seed treatment still allowed? I still have some bags in the shed.', 395),
    ('Old seed treatment discussion (closed)', 'demo_admin',
     'It is no longer approved. Take it to an official collection point for pesticide waste.', 390),
    ('Old seed treatment discussion (closed)', 'demo_moderator',
     'The question is answered, so I am locking this thread. Please open a new one for current products.', 385),

    -- Tractors & Machinery
    ('Tractor loses power under load, black smoke', 'demo_admin',
     'Check the air filter first. A blocked filter gives exactly these symptoms and costs almost nothing to fix.', 6),
    ('Tractor loses power under load, black smoke', 'demo_moderator',
     'If the filter is clean, it could be the injectors or the turbo. Look for oil around the turbo pipes.', 5),
    ('Tractor loses power under load, black smoke', 'demo_user',
     'It was the air filter. Full of dust from the harvest. Thanks!', 3),

    -- Fruit, Vegetables & Greenhouses
    ('Tomato leaves curling in the greenhouse', 'demo_moderator',
     'At 38 °C it is almost certainly heat stress. Open the vents earlier in the day and use a shade net.', 10),
    ('Tomato leaves curling in the greenhouse', 'demo_admin',
     'If the new leaves are also yellow and small, look for whiteflies. They carry a virus that also curls leaves.', 8),

    ('Apple scab spray program for a small orchard', 'demo_user',
     'Start at green tip and spray after every rain in spring. That is when the infection happens.', 56),
    ('Apple scab spray program for a small orchard', 'demo_admin',
     'Also rake or chop the fallen leaves in autumn. Scab survives the winter on them.', 52),
    ('Apple scab spray program for a small orchard', 'demo_moderator',
     'Good tip, I left the leaves last year. Will clean them up this autumn.', 48),

    -- Livestock & Animal Husbandry
    ('Calves with diarrhea in the first week', 'demo_moderator',
     'Check the hygiene of the calving pen and the feeding buckets. Most early scours come from the environment.', 16),
    ('Calves with diarrhea in the first week', 'demo_admin',
     'Ask your vet about vaccinating the cows before calving. It worked well on our farm.', 14),
    ('Calves with diarrhea in the first week', 'demo_user',
     'Good idea, I will talk to the vet this week. The buckets were not cleaned well enough, I must admit.', 12),

    -- Market Prices & Trading
    ('Wheat purchase prices this harvest', 'demo_user',
     'Same here, buyers are low this year. I am storing half and selling the rest now to cover costs.', 3),
    ('Wheat purchase prices this harvest', 'demo_moderator',
     'Prices usually go up a little after the harvest rush. But storing has its own costs, so calculate both.', 2.5),
    ('Wheat purchase prices this harvest', 'demo_admin',
     'I will wait until winter and see. Thanks for sharing your numbers.', 2),

    -- Weather & Field Conditions
    ('Late frost damage on early sown corn', 'demo_admin',
     'At V2 the growing point is still below ground, so plants usually recover. Check again in 4 to 5 days.', 20),
    ('Late frost damage on early sown corn', 'demo_user',
     'New green leaves are coming out. Looks like they will make it.', 16)
) AS r (thread_title, username, body, hours_ago)
WHERE NOT EXISTS (
  SELECT 1
    FROM replies
   WHERE replies.thread_id = (SELECT id FROM threads WHERE title = r.thread_title)
     AND replies.body = r.body
);

-- A thread's last activity is its newest reply, if it has one.
UPDATE threads t
   SET last_activity_at = latest.created_at
  FROM (
    SELECT thread_id, MAX(created_at) AS created_at
      FROM replies
     GROUP BY thread_id
  ) AS latest
 WHERE latest.thread_id = t.id
   AND latest.created_at > t.last_activity_at;
