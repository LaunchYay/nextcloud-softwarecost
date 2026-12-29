# Software Cost for Nextcloud

What an online tool costs for your number of people, right in your notes, chats and cards. With the maker's page and the day on which the price was seen.

1. Type `/` in Text, Talk, Deck or Mail and choose **Software cost**.
2. Type a tool with a number of people: `calendly 12`. Without a number you can choose 5, 10 or 25.
3. The card with the price stands in your text. A colleague who pastes the address of a tool's page at [skiptherest.com](https://skiptherest.com) gets the same card.

## What it sends

The search stays on your server: it looks in a list of tools that your server fetches once a week. When a card is shown, your server asks the free API of Skip The Rest for that one tool and that number of people. It sends no name, no address of your Nextcloud and nothing of what people type. The answer is kept for a day when your Nextcloud has a memory cache. No key, no account. The API is described at [skiptherest.com/api](https://skiptherest.com/api).

## Install

From the app store in your Nextcloud, or by hand: unpack the `softwarecost.tar.gz` of the [latest release](https://github.com/LaunchYay/nextcloud-softwarecost/releases) in the folder `custom_apps` and switch the app on. It is tested on Nextcloud 33, 34 and 35, in the real Smart Picker.

The prices are for small teams that buy online. A tool that gives its price only on request has none here.

Made by [Skip The Rest](https://skiptherest.com), which compares online software for small teams. MIT licence.
