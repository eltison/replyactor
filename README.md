# Reply Actor

GLPI plugin. When someone answers a ticket, a change or a problem without being one of its actors, they become an observer, or a technician if they say they are handling it.

People often reply to a ticket of their team without adding themselves to it. When notifications go to named actors only, the person who replied never gets the next answers. This plugin adds them to the item when they reply.

## Behaviour

When the current user is not a requester, technician or observer of the item, an information box appears at the bottom of the answer form:

```
You are not on this ticket. If you reply, you become:
(•) Observer
( ) Technician (I handle the ticket)
```

- Observer is selected by default.
- Technician is offered only when the user may take the item: on a ticket, the "Steal a ticket" right, or "To be in charge of a ticket" when no technician is assigned yet; on a change or a problem, the update right.
- Users who cannot be assigned see a single line telling them they will be added as observers.
- Nothing is shown to someone who is already named on the item. Being a member of an assigned or observer group does not count as being named.
- Private followups work the same way.

When the followup is saved:

- Observer: the user is added as observer, with no "new observer" notification to the other observers.
- Technician: the user is assigned as GLPI does it from the actors panel. Technicians are notified and a new ticket moves to "Processing (assigned)".
- The choice is checked again on the server: rights and actors are read at save time, the posted value is only a request.

Followups created by the API, the mail collector, scripts or mass actions do not go through the form and never add an actor.

## Requirements

GLPI 11.0, developed on 11.0.13. No database table, no configuration page.

## Installation

Download the archive of the latest release into the `plugins` folder of GLPI, or clone the repository there:

```
cd /path/to/glpi
git clone https://github.com/eltison/replyactor.git plugins/replyactor
php bin/console plugin:install --username=<admin login> replyactor
php bin/console plugin:activate replyactor
```

Or from Setup > Plugins once the folder is in place.

## Translations

Strings live in `locales/replyactor.pot`. Add `locales/<lang>.po`, then build the `.mo` files with `msgfmt`, or with `python3 tools/compile_mo.py` where gettext is not installed. French is included.

## License

GPLv3 or later, see [LICENSE](LICENSE).
