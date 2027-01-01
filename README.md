# Services for Paymenter

What your customers can do with a service after they bought it. By Bloxent, part of Zrzur.

<!-- cover -->
![Services for Paymenter: pause, pay ahead, share](art/cover.png)
<!-- /cover -->

- **Pause.** The server turns off, the files stay and the paid days wait. It goes on by itself on its day, or earlier by a button. You set how long and how often.
- **What a pause costs** is up to you: nothing, an amount once, or a part of the paid days for the place that stays taken.
- **A clock** on the page of each service counts down to what comes next: the paid time is over, the server turns off, everything is deleted, or a pause ends.
- **Another owner.** Somebody can give a service to another person with a link. Server, price and paid days go along, and your team says yes first if you want it so.
- **Cancelling with a second look.** Your team can see every cancellation first. If nobody answers in time, it goes through by itself, so no customer is ever held.
- **Pay ahead**, for one period or up to three years at once, with less to pay for more months if you like. A bill nobody paid makes way for the normal one by itself.
- **One day for all bills.** People choose a day of the month and pay once for the days until then. A service only ever becomes longer.
- **Friends.** The owner gives a friend a link for one service. The friend can use the server, pay its bills with their own credit, or both, and sees nothing of the account.
- **Why people leave.** Reasons to choose from, and an offer for each: less on the next bills, a pause, or a word with you. You see what came of it.
- **Changed their mind?** A cancelled service can be kept until the day it ends.
- Seven languages, and it looks like your theme. With Bloxent Roost it takes every design.

<!-- pictures -->
## In pictures

### Pause, pay ahead, share

What people ask support for, on one page.

![Pause, pay ahead and share with friends](art/page.webp)

### What comes next, and when

The clock stands on the page of each service.

![The page of a service with a clock](art/clock.webp)

### What waits for your team

Cancellations and new owners, with one answer each.

![The list of wishes](art/wishes.webp)

### One day for all bills

People choose a day, pay the days until then, and get one bill from there on.

![The page One day for all bills](art/day.webp)

### Why people leave

The reason, their words, and who stayed with a better price.

![The list of reasons](art/leaving.webp)

### Offer something instead

For each reason another offer, or none.

![The list of reasons to leave](art/reasons.webp)

### In Arabic and on a phone

<img src="art/arabic.webp" width="66%" alt="The same page in Arabic, from right to left"> <img src="art/phone.webp" width="26%" alt="The same page on a phone">

<!-- /pictures -->

## Put it in

<!-- way -->
The short way is one press on our page [Bloxent](https://github.com/bloxent/paymenter-bloxent), or `blx shop install services` on the command line. By hand:
<!-- /way -->

1. Upload the file under *Extensions*, or unpack it into `extensions/Others/BloxentServices`.
2. Turn on **Services** and look through the settings. Everything can be turned off with a 0.
3. In the admin menu under *Services*, look at the reasons and what you offer for each. The first one starts with 20 % less for 3 bills: change it if that is too much for you.

Tried with Paymenter 1.6.3.

## Good to know

- A paused server still takes up its place on your machine. Count on that when you allow long pauses.
- Services paid by a subscription of a payment service cannot be paused, paid ahead or moved: that service takes its money on its own day.
- With an open bill nothing of this is possible. The page says so.
- With Bridge, Machines and the Pterodactyl link that comes with Paymenter, the server goes along to a new owner by itself. With any other server your team always says yes first, and changes the owner there. Friends and lower prices of the first owner do not go along, and neither do passwords: the new owner is told to change them.
- In many countries a customer may always cancel. Looking at it first is for mistakes, not for holding somebody: that is why it goes through by itself after your number of days, and never later than the paid time ends.
- When a pause was paid and is no longer possible, the money becomes credit.
- Handing a server over was tried with a real Pterodactyl 1.15.3. Not tried: a real payment provider and a real mailbox.
- Less for staying is given only to people who paid at least once, and once a year to each of them. It stands on the bill.
- A friend never sees a bill that has other services on it. When a bill a friend paid is refunded, the money goes to the owner.
- *Hold* in the list of pauses keeps a paused service off until your team lets it go.
- When Bloxent Guard is there too, what this extension knows goes into the file of a customer, and is deleted with the account.

## Test it

`tests/run.sh <container>` runs all checks in a local Paymenter and undoes everything. Never on a shop with customers.
