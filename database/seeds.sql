-- DUO PLAY Initial Seed Data

-- Insert The Two Exclusive Players (No public registration, zero passwords needed)
INSERT OR IGNORE INTO users (id, username, display_name, avatar, avatar_bg, bio, total_wins, total_losses, total_draws, total_points, is_online)
VALUES 
(1, 'olamilekan', 'Olamilekan', '👑', '#059669', 'Focused on winning & having fun together! ⚔️', 0, 0, 0, 0, 0),
(2, 'adunni', 'Adunni', '✨', '#D97706', 'Ready to outsmart you every round! 🎯', 0, 0, 0, 0, 0);

-- Insert User Presence
INSERT OR IGNORE INTO user_presence (user_id, current_page, is_in_game)
VALUES 
(1, 'dashboard', 0),
(2, 'dashboard', 0);

-- Insert The 10 Official Mini-Games
INSERT OR IGNORE INTO game_types (id, slug, name, category, icon, description, rules, points_win, points_draw)
VALUES 
(1, 'tic-tac-toe', 'Tic-Tac-Toe', 'Strategy', '❌⭕', 'Classic 3x3 strategy battle. Align 3 marks before your partner does!', 'Get 3 symbols in a row (horizontal, vertical, diagonal). Take turns. Rematch and Best-of-3 mode supported.', 3, 1),
(2, 'connect-four', 'Connect Four', 'Strategy', '🔴🟣', 'Gravity-powered disc dropping! Connect 4 discs in a line to triumph.', 'Tap a column to drop a disc. Discs fall to the lowest empty slot. First to align 4 horizontally, vertically, or diagonally wins.', 3, 1),
(3, 'rock-paper-scissors', 'Rock Paper Scissors', 'Quick Competition', '✊✋✌️', 'Secret simultaneous weapon picks. Unveil together in high-tension rounds!', 'Both players choose secretly. Choices reveal simultaneously once submitted. Best of 3 or 5 rounds.', 3, 1),
(4, 'battleship', 'Battleship', 'Strategy', '🚢⚓', 'Secret naval armada! Deploy 5 warships on a 10x10 grid and sink your partner''s fleet.', 'Secret placement: Carrier (5), Battleship (4), Cruiser (3), Submarine (3), Destroyer (2). Take turns firing radar coordinates. Sink all 5 ships to win.', 5, 0),
(5, 'dots-and-boxes', 'Dots & Boxes', 'Strategy', '📐⬛', 'Connect adjacent dots to close squares and claim territory with your color.', 'Take turns connecting 2 dots. When you complete the 4th side of a box, you claim it and get an immediate bonus turn! Most boxes wins.', 3, 1),
(6, 'word-scramble', 'Word Scramble', 'Brain Game', '🔤⚡', 'Race against the clock to unscramble fun, romantic, and playful words!', 'Both players get the same scrambled word. First to enter the correct unscrambled word wins the round + speed bonus.', 3, 0),
(7, 'couple-quiz', 'Couple Quiz', 'Romantic', '💖✨', 'Signature experience! Discover how well you really know each other.', 'Private answer submission. Answers reveal simultaneously. Compare your answers and see how aligned your hearts and minds are!', 2, 1),
(8, 'memory-match', 'Memory Match', 'Memory', '🃏🧠', 'Flip cards to find cute matching couples pairs on a shared memory board.', 'Take turns flipping 2 cards. A match keeps them face-up and earns an extra turn. Non-matches flip back. Collect the most pairs to win.', 3, 1),
(9, 'draw-and-guess', 'Draw & Guess', 'Creative', '🎨🖌️', 'One partner draws a secret word live while the other guesses in real time!', 'Drawing strokes stream live to your partner. Drawer gets secret prompt. Guesser types guesses into live chat. 60s timer.', 3, 0),
(10, 'truth-or-dare', 'Truth or Dare', 'Romantic & Playful', '🔥🤫', 'Spicy truths, sweet secrets, and hilarious dares designed for couples.', 'Choose Truth or Dare from Romantic, Funny, or Personal categories. Skip with playful consequences (e.g. 2-min massage, sweet selfie).', 2, 0);

-- Insert Built-in Couple Quiz Question Bank (50+ curated questions across 6 categories)
INSERT OR IGNORE INTO couple_questions (uuid, category, question, options_json, correct_answer, created_by, is_custom) VALUES
('cq-01', 'Romantic', 'Where was our dream first date or vacation spot?', '["Paris, France","Bali, Indonesia","Cozy cabin in the mountains","Tokyo, Japan"]', 'Paris, France', 0, 0),
('cq-02', 'Romantic', 'What first caught your attention about me?', '["My eyes and smile","My sense of humor","My voice and conversation","My style and energy"]', 'My eyes and smile', 0, 0),
('cq-03', 'Favorite Things', 'What is my ultimate favorite comfort food?', '["Pizza with extra cheese","Jollof rice and plantain","Sushi & spicy ramen","Homemade pasta & garlic bread"]', 'Pizza with extra cheese', 0, 0),
('cq-04', 'Favorite Things', 'What is my go-to movie or series genre when relaxing?', '["Romantic comedy","Sci-Fi / Mind-bending thriller","True crime documentary","Animated / Anime classic"]', 'Romantic comedy', 0, 0),
('cq-05', 'Relationship Memories', 'Who usually falls asleep first when we watch movies together?', '["You always do! 😴","I definitely do! 🛌","We both stay up late","Depends on the movie"]', 'You always do! 😴', 0, 0),
('cq-06', 'Relationship Memories', 'What song immediately reminds you of us?', '["A slow romantic ballad","An upbeat summer roadtrip song","Our favorite chill lo-fi track","The song playing when we first danced"]', 'A slow romantic ballad', 0, 0),
('cq-07', 'Personal Preferences', 'If I could wake up anywhere tomorrow morning, where would it be?', '["Overwater villa by turquoise sea","Misty forest with rain and hot cocoa","Bustling vibrant city skyline penthouse","In our own bed cuddling together"]', 'In our own bed cuddling together', 0, 0),
('cq-08', 'Personal Preferences', 'Am I an early bird sunrise person or a midnight owl?', '["Early bird 🌅","Night owl 🦉","Chaotic neutral sleep schedule","Perpetually sleepy 😴"]', 'Night owl 🦉', 0, 0),
('cq-09', 'Future Plans', 'What is one bucket-list adventure we have to experience together?', '["Hot air balloon at sunrise in Cappadocia","Road trip along scenic coastal highways","Scuba diving in coral reefs","Building our dream cozy home together"]', 'Building our dream cozy home together', 0, 0),
('cq-10', 'Future Plans', 'If we could adopt any pet together right now, what would it be?', '["A fluffy golden retriever puppy 🐶","A sweet playful kitten 🐱","Two mischievous bonded cats","A cute exotic bunny 🐰"]', 'A fluffy golden retriever puppy 🐶', 0, 0),
('cq-11', 'Funny Moments', 'What is my most hilarious or quirky habit?', '["Talking or making cute sounds randomly","Obsessing over snacks in the pantry","Stealing all the blankets at night","Dancing with no music playing"]', 'Stealing all the blankets at night', 0, 0),
('cq-12', 'Funny Moments', 'Who takes longer getting ready before heading out?', '["You by a mile! 💅","Me, perfection takes time! 👑","We are both super fast","We both take forever!"]', 'Me, perfection takes time! 👑', 0, 0),
('cq-13', 'Romantic', 'What is your favorite way to be comforted after a long stressful day?', '["A long tight warm hug & silence","Head massage / back scratches","A delicious meal cooked for me","Listening to me vent patiently"]', 'A long tight warm hug & silence', 0, 0),
('cq-14', 'Romantic', 'How many times a day do you think about me when we are apart?', '["Constantly, non-stop! ❤️","Whenever something funny happens","Every time I check my phone","More than I will ever admit 🙈"]', 'Constantly, non-stop! ❤️', 0, 0),
('cq-15', 'Favorite Things', 'What is my favorite hot or iced beverage to order?', '["Iced vanilla latte / iced coffee ☕","Matcha latte with oat milk 🍵","Refreshing fruit smoothie / boba 🧋","Hot herbal tea with honey 🍯"]', 'Iced vanilla latte / iced coffee ☕', 0, 0);

-- Insert Built-in Truth or Dare Challenges (Romantic, Funny, Personal)
INSERT OR IGNORE INTO game_challenges (uuid, type, category, challenge, punishment, created_by, is_custom) VALUES
('tod-t01', 'truth', 'romantic', 'What was the exact moment you realized you had strong feelings for me?', 'Send a 20-second voice note saying 3 sweet things you adore about me! 🎙️', 0, 0),
('tod-t02', 'truth', 'romantic', 'What is your absolute favorite physical feature or trait of mine?', 'Blow 5 kisses into the camera and send a quick reaction! 😘', 0, 0),
('tod-t03', 'truth', 'romantic', 'If we could relive one special day from our memories together, which day would you pick?', 'Share your favorite photo of us in chat right now! 📸', 0, 0),
('tod-t04', 'truth', 'funny', 'What is the most ridiculous thought you had on our first conversation or date?', 'Send the funniest selfie face you can make right now! 🤪', 0, 0),
('tod-t05', 'truth', 'funny', 'If I was a fictional cartoon character or animal, who or what would I be and why?', 'Do your best impression of me on voice chat for 15 seconds! 😂', 0, 0),
('tod-t06', 'truth', 'personal', 'What is a secret dream or goal you haven''t told many people about?', 'Promise to cook or treat your partner to their favorite dessert! 🍰', 0, 0),
('tod-t07', 'truth', 'personal', 'What is something small that your partner does that always makes your day better?', 'Type a 3-sentence love letter in chat right now! 💌', 0, 0),
('tod-t08', 'truth', 'romantic', 'What is one cute outfit or style you love seeing your partner wear?', 'Send a heart reaction spree! ❤️🔥', 0, 0),
('tod-d01', 'dare', 'romantic', 'Sing the chorus of our favorite romantic song on voice chat right now!', 'Record a 15-second sweet audio whisper! 🎶', 0, 0),
('tod-d02', 'dare', 'romantic', 'Send a selfie right now making the most affectionate romantic face you can!', 'Give a 2-minute massage promise coupon! 💆', 0, 0),
('tod-d03', 'dare', 'funny', 'Speak in a dramatic French or British accent for the next 3 rounds of the game!', 'Send 10 hilarious emojis in 5 seconds! 🤡', 0, 0),
('tod-d04', 'dare', 'funny', 'Take a selfie balancing a random household item on your head and send it!', 'Change your partner''s nickname to something adorably silly! 🐱', 0, 0),
('tod-d05', 'dare', 'romantic', 'Describe in vivid detail our dream future vacation home together!', 'Make breakfast or morning coffee promise! ☕🥞', 0, 0),
('tod-d06', 'dare', 'personal', 'Whisper three genuine compliments directly into your microphone!', 'Grant your partner one free game rematch right now! 🎮', 0, 0);

-- Insert Initial Couple Sweet Notes
INSERT OR IGNORE INTO couple_notes (uuid, author_id, note_text, color, pinned) VALUES
('cn-01', 1, 'First person to 50 wins picks our next vacation getaway! ✈️🏖️', '#EC4899', 1),
('cn-02', 2, 'Movie night this weekend: your turn to pick the snacks & film! 🍿🎬', '#8B5CF6', 0),
('cn-03', 1, 'You are my absolute favorite person in the whole universe. Always. 💕👑', '#F59E0B', 1);

-- Insert Initial Couple Playful Forfeits
INSERT OR IGNORE INTO couple_forfeits (uuid, title, description, assigned_to, assigned_by, status) VALUES
('cf-01', 'Breakfast in Bed', 'Cook or order partner''s favorite breakfast with morning coffee! 🥞☕', 1, 2, 'pending'),
('cf-02', '15-Minute Massage', 'A relaxing shoulder or back massage with your favorite soothing music. 💆', 2, 1, 'pending'),
('cf-03', 'Sweet Voice Serenade', 'Sing a chorus of your partner''s favorite song over live voice call. 🎶', 1, 2, 'pending'),
('cf-04', 'Dessert Delivery', 'Surprise your partner with their favorite pastry, boba, or ice cream! 🍨', 2, 1, 'fulfilled');


