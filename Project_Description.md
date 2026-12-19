# Project Description

## Overview
This is a fully-functional web application for facilitating raffle draws of all kinds. It allows users to create a raffle draw, add prizes to the raffle draws, and perform draw with nice visualization and winner animation.

## Features
- Standard laravel authentication. Users must create an account in order to use the system. All functions except the login page is auth protected
- Users can create a raffle. Within a raffle, users can add prizes with name, value(optional), picture (optional), donor (optional)
- Users can add raffle entries (these are the potential winners of the raffle) into a raffle.
- Raffle entries can also be added by uploading a csv file.
- List of raffled items with winners
- Listings of raffle entries, winners, non-winners
- Listings of raffle prizes
- When drawing, the user first selects a prize which shows a name and picture of it if any, and then click on draw to select a lucky winner for that particular selected prize. The draw action should show a nice animation flashing the names of the raffle entries very quickly until a winner is drawn at which point another animation is done like confetti effect to announce the winner.
- Sometimes there is a rule that a drawn winner will be disqualified if he/she is not in the vicinity. Therefore, there should also be a button for trashing a drawn winner.
- The draw page must also have an option to draw from all entries or just the non-winning entries. The draw must pick from the non-winning entries by default.

Note: You can give suggestions to additional features that are not mentioned here.

## Access Rules
- All pages and functions require a logged-in user, except the login and registration pages. There are no public or shared pages.
- A user can only see and manage the raffles they created, together with those raffles' prizes, entries and draws. Accessing another user's raffle must be denied (enforced with authorization policies, not just hidden in the UI).

## Draw Rules
- **The server picks the winner.** When the user clicks draw, the server selects a random eligible entry (using a cryptographically secure random source), saves the draw, and returns the winner. The name-flashing animation in the browser is only a visual effect that ends on the winner chosen by the server. Refreshing the page or tampering in the browser cannot change a result.
- **Eligible entries:**
  - *Non-winning entries (default):* entries of the raffle with no active (`won`) draw in the current round (see Rounds).
  - *All entries:* every entry of the raffle. In this mode an entry may win more than one prize.
  - *Disqualified entries:* in both modes, an entry that was disqualified for any prize of the raffle is left out of the draw. Ticking "Include disqualified entries" on the draw page (unticked by default) lets these entries be drawn again. In the listings and statistics, an entry whose only draws were disqualified still counts as non-winning.
- **Disqualification:** trashing a winner marks that single draw as `disqualified`; the record is kept, not deleted. The entry is left out of later draws of the raffle, unless it is reinstated or disqualified entries are included (see above). Prizes it won in other draws are not affected.
- **Rounds:** a raffle starts in round 1. When every entry that isn't disqualified has won in the current round and prizes are left, "Start new round" on the draw page lets them all win once more. Winners keep their earlier prizes, nothing is deleted, and an entry never wins the same prize twice, also across rounds. Disqualified entries stay out unless reinstated. Starting a round asks for confirmation and can't be undone. The entries list and statistics keep counting wins over the whole raffle.
- **Reinstating:** the entries list shows which entries are disqualified, and for which prizes. Reinstating an entry there lets it be drawn again like any other entry. It does not get back the prize it lost, and its disqualified draws stay in the history, marked with the time of reinstatement. If it is disqualified again later, it is left out again.
- **Cancelling a draw:** while the names are flashing, the draw can be cancelled with Esc or a Cancel button. The draw is deleted with no record, no winner is shown, and the prize slot stays open. Leaving the draw page during the animation also cancels it. As a safeguard, only a draw made in the last 2 minutes that is still an unclaimed win can be cancelled.
- **Prize quantity:** a prize's quantity is the number of winners it gets (quantity 1 by default, so 1 winner). A prize with a quantity of 3 has 3 winners. Each click on draw picks one winner, so the prize is drawn 3 times. The prize is complete once its number of active (`won`) draws equals its quantity. Disqualifying a winner frees up that slot, so the prize can be drawn again until it has its full number of winners.
- **Safety checks:**
  - A prize whose winners are complete cannot be drawn again.
  - The draw button is disabled when there are no eligible entries left.
  - Trashing a winner asks for confirmation first.

## Draw Page
- At least the draw page must fit on one whole full screen, as it will be projected during draws.
- **Presentation (fullscreen) mode:** a button that hides the header and sidebar and switches the browser into fullscreen, with large text and high contrast for readability on a projector.
- **Keyboard controls:**
  - Space: draw
  - Left / Right arrows: previous / next prize
  - Esc: cancel the draw while names are flashing; otherwise exit fullscreen
  - F: toggle fullscreen
- **Sound effects:** a drum roll while names are flashing and a fanfare with the confetti, with a mute toggle.
- **Recent winners strip:** shows the last few winners of the raffle on the draw screen.
- **Raffle branding:** the raffle's logo or banner, if uploaded, is shown on the draw screen.

## Entries and Prizes
- **CSV import:**
  - A downloadable CSV template.
  - A preview step that shows valid rows, duplicate rows (matched on `reference` when present) and invalid rows before the user confirms the import.
  - A clear error report for rows that were skipped.
- **Paste a list:** entries can also be added by pasting names into a text box, one per line.
- **Search and pagination** on the entry, winner and non-winner listings, as raffles can have thousands of entries.
- **Prize ordering:** prizes have a drawing order (e.g. smallest prize first, grand prize last). The draw page follows this order by default: it preselects the first prize that still needs winners, and the arrow keys move through prizes in this order. The order is only a guide: the user can select any prize that still needs winners and draw it out of order.
- **Prize claiming:** a winner can be marked as having claimed their prize, with the time it was claimed.

## Results and Administration
- **Raffle dashboard:** shows the number of entries, prizes, prizes still to be drawn, winners and disqualifications.
- **Raffle status:** a raffle is `draft`, `ongoing` or `completed`.
- **Export winners:** export the winners list to CSV, and a print-friendly page or PDF for posting.
- **Duplicate a raffle:** copy a raffle with its prizes, and optionally its entries, to set up a recurring event quickly.
- **Draw history:** disqualified draws are kept and listed, so there is a record of everything that happened during the draw.

## Architecture
- Laravel, Inertia, Vue (laravel breeze)
- Tailwind CSS
- MySQL database

## Database Design

- users [id, name, email, password ..] (standard laravel user)
- raffles [id, user_id, title, description (optional), date, venue, status (draft / ongoing / completed), current_round (default 1), logo_path (optional)]
- prizes [id, raffle_id, name, value (optional), donor (optional), photo_path (optional), quantity (default 1), sort_order]
- entries [id, raffle_id, name, reference (optional: ticket number, employee ID, etc.), description (optional)]
- draws [id, raffle_id, prize_id, entry_id, round (default 1), status (won / disqualified), drawn_at, disqualified_at (nullable), reinstated_at (nullable), claimed_at (nullable)]

Notes:
- `raffles.user_id` is the owner of the raffle and is used for the access rules above.
- `draws` is the source for the winners and non-winners listings, the draw history, prize claiming and exports.
- `entries.reference` should be unique within a raffle when provided, so two entries with the same name can be told apart and CSV imports can skip duplicates.
- Deleting a raffle deletes its prizes, entries and draws.

Note: You are welcome to suggest addendums as the need arises.

## UI Theme
- main color marian blue

## Layout
main header at the top, main navigation at the sidebar. As this will be project on the screen during draws, at least the draw page must fit on one whole full screen.
