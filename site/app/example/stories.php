<?php
// Made-up articles, so a new site does not start empty. Pictures: section, focus, credit.
// text: a string is a paragraph, "# " a small headline, "> words | who" a quote, [name, words] a picture, ['sky', words] the video, ['gallery', title, [name, words]...] a gallery
$pictures = [
    'bridge' => [66, 42, 'Emil Aster', 'A long bridge over water'], 'chip' => [45, 55, 'Noor Halim', 'A small computer chip up close'], 'city' => [55, 45, 'Priya Nandal', 'A city in the evening'], 'fruit' => [35, 60, 'Lena Voss', 'Fruit on a market stall'], 'peaks' => [45, 35, 'Emil Aster', 'Snow on high mountains'],
    'port' => [50, 50, 'Priya Nandal', 'Containers in a port'], 'stadium' => [60, 50, 'Kit Lowell', 'A stadium with its lights on'], 'stage' => [45, 45, 'Alma Whitlock', 'The stage of a theatre'], 'stars' => [58, 60, 'Noor Halim', 'A sky full of stars'], 'wind' => [35, 40, 'Emil Aster', 'Wind turbines'],
];
$stories = [
    // section, hours ago, writer, picture, headline, short text, topics, text
    ['World', 2, 'Mara Ellison', 'bridge', 'The strait bridge opens after nine years of work', 'The crossing now takes 14 minutes. The ferry took two hours, on the days it sailed.', ['Bridges', 'Travel'], [
        'The first car across was a bakery van. Its driver had not planned that. He was early, the barrier went up, and a man in a yellow jacket waved him on.',
        'By noon about 6,000 cars had followed him. The bridge is 7.8 kilometres long and stands on 61 legs, the deepest of them 48 metres under water.',
        'For people on the islands it changes small things first. The dentist is now half an hour away. So is the cinema.',
        '> My daughter was born on that ferry. I will miss it, but I will not miss it in January. | Anja Moll, teacher',
        '# What it costs to cross',
        'A car pays the same as a loaf of bread. Bicycles and buses go free. The price stays like this for two years, and then the council looks at it again.',
        'The last ferry left at six this morning with eleven passengers. Four of them had come only to say goodbye.',
    ]],
    ['World', 5, 'Tomas Reyk', '', 'Two border towns will share one hospital', 'Patients on both sides can use it from March.', ['Health'], [
        'The two town halls are 900 metres apart, with a river and a border between them. Until now each had plans for a hospital of its own, and neither had the money.',
        'The new one gets 120 beds and doctors from both sides. Signs will be in two languages. So will the menu, which took three meetings.',
        'It opens on 1 March. The old clinic on the south bank stays open until summer.',
    ]],
    ['World', 6, 'Ines Calder', '', 'Count goes into a second day on the islands', 'Two boxes came in by boat after dark.', ['Elections'], [
        'The count stopped at midnight, when the last two boxes had arrived but the people who count had been at it for seventeen hours.',
        'They start again at nine. Four seats are still open, and in one of them the two leading candidates are eleven votes apart.',
        'The result is expected in the afternoon.',
    ]],
    ['City', 1, 'Joel Hartmann', '', 'Council votes to keep the night buses running until spring while it looks for someone to pay for them after that', 'Eleven routes were due to stop on 1 January.', ['Buses', 'Council'], [
        'The vote was 23 to 20, just before eleven at night. Several people in the public seats had to leave before it was over. They had a bus to catch.',
        'The money for three more months comes from the road budget. Two streets will be repaired later than planned.',
        'About 2,100 people use the night buses on a normal weekday. Most of them work in hospitals, kitchens and cleaning.',
        'The council wants an answer by the end of February on who pays from April. It has asked the airport, the hospital and the university.',
    ]],
    ['City', 3, 'Priya Nandal', 'city', '4,000 homes planned for the old docks', 'Half would be rented below market price.', ['Housing', 'Council'], [
        'The last crane left the docks six years ago. Since then the place has had a car park, a circus and a lot of gulls.',
        'The new plan has 4,000 homes, two schools and a tram stop. The tallest house would have twelve floors. An earlier plan had thirty, and nobody liked it.',
        '# When it could start',
        'People can say what they think until 20 February. If the council agrees after that, the ground is cleared in autumn, and the first people move in four years from now.',
    ]],
    ['Business', 4, 'Owen Strand', 'port', 'Port clears its backlog and freight prices start to fall', 'The last of 11,000 waiting containers left the yard overnight.', ['Shipping', 'Prices'], [
        'For nine weeks there was hardly room to turn a truck. This morning you could play football on the north yard, and two crane drivers did.',
        'The price for moving one container has dropped by a fifth since the start of the month. Shops say it takes about ten weeks until customers notice.',
        'The port has kept the 140 extra workers it hired in autumn. It says it needs them for the spring.',
    ]],
    ['Business', 7, 'Lena Voss', '', 'Bakers say flour is getting cheaper at last', 'Bread will follow, but not at once.', ['Prices', 'Food'], [
        'A sack of flour costs 14 per cent less than in summer. It is the first time in two years that the number on the bill went down.',
        'Most bakers still have expensive flour in the cellar. They want to use that up first. After that, some say, the small loaf could be cheaper by February.',
    ]],
    ['Business', 27, 'Owen Strand', '', 'Shop rents drop for the first time in six years', 'The side streets were first.', ['Shops'], [
        'A shop in the centre now costs four per cent less to rent than a year ago. In the side streets it is nine per cent.',
        'Forty shops that stood empty in spring have found somebody. Among the new ones are a bicycle repair shop, two tailors and a place that only sells soup.',
    ]],
    ['Climate', 1, 'Sofia Brandt', 'wind', 'Wind met half the country’s power demand for a full day', 'Sunday was the first time it lasted from midnight to midnight.', ['Wind power', 'Electricity'], [
        'At two minutes past midnight on Monday the people in the control room checked the number one more time. Then somebody went to look for the biscuits.',
        'Wind had supplied at least half of the country’s electricity for every minute of Sunday. It has reached that share before, for an hour here and an afternoon there. It had never held it for a whole day.',
        '“We were watching the early evening,” said Hanna Koll, who ran the late shift. “Everybody comes home, everybody cooks. That is when it usually slips.” At ten past six it stood at 50.4 per cent. It stayed there for eleven minutes and climbed again.',
        '# A cold day, and a windy one',
        'Demand was high. Most of the country was below freezing, and electric heating alone took a fifth of the power. What helped was the wind itself, which blew at a steady 14 metres a second along the whole west coast.',
        'The repair ship <i>Ines Marie</i> stayed in port because of the swell. Its crew of nine spent the day painting the galley.',
        '> Ten years ago I had a list of days with too little wind. This winter I started a second list, for days with too much. | Hanna Koll, shift leader',
        'Too much wind has to go somewhere. On Sunday the spare power went to three places: a cable across the strait, the batteries at the port, and the lights at the Rovers’ ground, where they were testing them for tonight.',
        ['gallery', 'Sunday in five pictures', ['wind', 'The Harrow Point wind farm at eight in the morning.'], ['port', 'The container yard charged its batteries all afternoon.'], ['city', 'Ten past six, when everybody comes home.'], ['stadium', 'The lights at the Rovers’ ground, on for a test.'], ['stars', 'Midnight, and the number still held.']],
        '# And on a still day?',
        'The same turbines made nine per cent of the country’s power on 10 November, the lowest day of this autumn. Gas filled the gap, as it still does most weeks.',
        'Koll has the next few days on a screen above her desk. Monday looks good. Tuesday, she said, is one for the first list.',
    ]],
    ['Climate', 25, 'Emil Aster', 'peaks', 'Glacier survey finds less ice than the maps show', 'A team spent six weeks measuring 40 glaciers on foot.', ['Mountains', 'Ice'], [
        'The maps they carried were eleven years old. On the third day the team put its tent where the map had 30 metres of ice.',
        'Of the 40 glaciers they measured, 37 were smaller than on the map. Two had not changed much. One could not be found.',
        'The new numbers go to the towns below, which take their summer water from the ice. The first of them wants to build a reservoir.',
    ]],
    ['Climate', 9, 'Emil Aster', '', 'Town moves its river wall back 200 metres', 'The old fields will flood on purpose.', ['Rivers'], [
        'For a century the wall by the river was made higher after every flood. Now the town moves it away from the water instead.',
        'The fields in between will be under water for a few weeks each winter. The farmer who owned them was paid, and keeps the hay in summer.',
    ]],
    ['Climate', 29, 'Sofia Brandt', '', 'Bees were out looking for food in December', 'There was not much to find.', ['Animals'], [
        'It was 13 degrees on the south side of the botanical garden, and the bees came out. The only thing in flower was one mahonia by the bins.',
        'Beekeepers say this costs the bees more than it gives them. Some have started to feed sugar, two months early.',
    ]],
    ['Science', 8, 'Noor Halim', 'stars', 'A small telescope finds a new comet', 'It should be bright enough to see without binoculars in May.', ['Space'], [
        'The telescope is not much bigger than a bucket. It stands on the roof of a school, and on 9 December it took a picture with one dot too many.',
        ['sky', 'The school roof at night, twelve seconds of it.'],
        'Three big telescopes have now looked at the same place. The dot is a comet, about four kilometres wide, on its way in.',
        'In May it will pass at a safe distance, and with some luck it can be seen with the naked eye for two weeks. The best place to look is low in the west, an hour after sunset.',
    ]],
    ['Science', 10, 'Noor Halim', 'chip', 'This chip runs for a year on one small battery', 'It is meant for sensors in places nobody can reach.', ['Computers'], [
        'Most of the time the chip does nothing at all, and that is the trick. It wakes up when something changes, says so, and goes back to sleep.',
        'The first hundred will be built into a dam, where they listen for cracks. Changing a battery there means sending a diver.',
        ['chip', 'The chip is smaller than a fingernail.'],
        'A second version is planned that needs no battery and lives on the warmth of a water pipe.',
    ]],
    ['Sport', 1, 'Dan Okoro', 'stadium', 'Rovers go home tonight after two seasons away', 'All 31,000 tickets went in under an hour.', ['Rovers', 'Football'], [
        'The grass was laid in October and has been looked at more than some of the players. Tonight at eight somebody finally gets to run on it.',
        'For two seasons the Rovers played their home games 40 kilometres from home. They won six of them.',
        'The new north stand has 9,000 seats and a roof that keeps the rain off nearly all of them. The old scoreboard stays. It took a petition, but it stays.',
    ]],
    ['Sport', 6, 'Kit Lowell', '', 'Marathon moves to the river for the first time', 'The hill is out, the bridges are in.', ['Running'], [
        'No more hill at kilometre 34. The new course follows the river for most of the way and crosses it five times.',
        'The city expects 14,000 runners on 2 May. Places can be had from Monday at noon.',
    ]],
    ['Sport', 28, 'Dan Okoro', '', 'Three new names in the under-21 squad', 'One of them is 17.', ['Football'], [
        'The coach has picked two defenders and a goalkeeper who have never played for the country before. The keeper turned 17 in November and has a maths test the morning after the game.',
        'They play on 14 January, away.',
    ]],
    ['Culture', 3, 'Alma Whitlock', 'stage', 'The Grand Theatre lights up again', 'It has been dark since the roof came down four winters ago.', ['Theatre'], [
        'The chandelier went up on Tuesday, in 212 boxes. By Thursday night it was one piece again, and somebody pressed the switch.',
        'The seats are new and a little wider. The curtain is the old one. It was at a cleaner’s when the roof fell in, and that is the only reason it is still here.',
        ['gallery', 'The night before the opening', ['stage', 'The new lights, tested for the first time.'], ['city', 'The view from the roof, which is a roof again.'], ['fruit', 'The market next door sent a basket.']],
        'The first play is on Saturday. It is a comedy, and it is sold out until March.',
    ]],
    ['Culture', 11, 'Lena Voss', 'fruit', 'What the market traders cook at home in winter', 'Six stallholders and six cheap dinners.', ['Food', 'Markets'], [
        'They sell vegetables from five in the morning. What do they still want to see in the evening? We asked six of them.',
        '<b>Rosa, potatoes:</b> soup with leeks, and the rind of whatever cheese is left.',
        '<b>Idris, apples:</b> pancakes. “I do not want to talk about apples.”',
        '<b>Marit, cabbage:</b> cabbage, in a very hot pan, with butter and nothing else.',
        'The other three said beans, beans and a sandwich.',
    ]],
    ['Culture', 26, 'Lena Voss', '', 'Libraries will open on Sundays again', 'From one to six, starting in January.', ['Books'], [
        'All nine libraries open on Sundays from 10 January. On Mondays they stay closed instead.',
        'Nobody has to be quiet on the ground floor. Upstairs, please.',
    ]],
    ['Culture', 30, 'Alma Whitlock', '', 'A film shot on one street, over eleven years', 'The baker is in nearly every scene.', ['Film'], [
        'She filmed out of her own window at first. Then she went down and asked for names.',
        'The film has no story, only a street. In eleven years one tree is cut down, two are planted, and a boy with a scooter grows up and drives the bus.',
        'It runs from Thursday at the Lux, with the baker in the front row.',
    ]],
];
return [$pictures, $stories];
