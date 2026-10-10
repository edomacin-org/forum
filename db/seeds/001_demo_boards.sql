
INSERT INTO boards (name, slug, description, position)
VALUES
  (
    'General Discussion',
    'general-discussion',
    'Discuss farming in general, introduce yourself, ask questions, and share your experiences with the community.',
    1
  ),
  (
    'Tractors & Machinery',
    'tractors-machinery',
    'Talk about tractors, combines, farm equipment, implements, maintenance, repairs, and spare parts.',
    2
  ),
  (
    'Crop Farming',
    'crop-farming',
    'Discuss wheat, corn, soybeans, sunflowers, planting, soil preparation, fertilization, crop protection, and yields.',
    3
  ),
  (
    'Fruit, Vegetables & Greenhouses',
    'fruit-vegetables-greenhouses',
    'Share advice on fruit growing, orchards, vineyards, vegetable production, greenhouses, irrigation, and plant diseases.',
    4
  ),
  (
    'Livestock & Animal Husbandry',
    'livestock-animal-husbandry',
    'Discuss cattle, pigs, sheep, goats, poultry, animal nutrition, breeding, health, and livestock management.',
    5
  ),
  (
    'Seeds, Fertilizers & Crop Protection',
    'seeds-fertilizers-crop-protection',
    'Discuss seeds, fertilizers, pesticides, agricultural supplies, product reviews, and crop protection practices.',
    6
  ),
  (
    'Market Prices & Trading',
    'market-prices-trading',
    'Share crop and livestock prices, discuss market trends, find buyers, and exchange information about production costs.',
    7
  ),
  (
    'Grants, Subsidies & Funding',
    'grants-subsidies-funding',
    'Discuss agricultural subsidies, government grants, rural development programs, farm loans, and funding opportunities.',
    8
  ),
  (
    'Classifieds & Marketplace',
    'classifieds-marketplace',
    'Buy, sell, and trade farm machinery, equipment, spare parts, livestock, land, agricultural products, and services.',
    9
  ),
  (
    'Weather & Field Conditions',
    'weather-field-conditions',
    'Share local weather reports and discuss rainfall, drought, frost, hail, soil conditions, and crop development.',
    10
  )
ON CONFLICT (slug) DO NOTHING;
