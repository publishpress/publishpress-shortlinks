# Autolink nofollow regression checks

Run from the repository root:

```sh
php tests/Autolink/nofollow.php
```

Requires PHP with DOM and mbstring. The standalone fixture loads the production autolinker, toggle inheritance, redirect resolver and WPDK utilities. Only WordPress persistence, hooks and caches are simulated; no database, network or live site is used.

Checks cover the saved global setting, explicit and legacy per-link overrides, existing cached rules, global/per-link cache invalidation, actual DOM output and preservation of authored links and unrelated rel attributes. The plugin's existing default-on behavior is retained when no global value has been saved.
