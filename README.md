# User Group Management

[![CI](https://github.com/xperseguers/t3ext-mr_usrgrpmgmt/actions/workflows/ci.yml/badge.svg?branch=master)](https://github.com/xperseguers/t3ext-mr_usrgrpmgmt/actions/workflows/ci.yml)
[![Latest Stable Version](https://poser.pugx.org/causal/mr_usrgrpmgmt/v/stable)](https://extensions.typo3.org/extension/mr_usrgrpmgmt/)
[![License](https://img.shields.io/github/license/xperseguers/t3ext-mr_usrgrpmgmt.svg?style=flat-square&label=License)](https://github.com/xperseguers/t3ext-mr_usrgrpmgmt/blob/master/LICENSE)
[![Total Downloads](https://poser.pugx.org/causal/mr_usrgrpmgmt/d/total)](https://packagist.org/packages/causal/mr_usrgrpmgmt)

This is a Backend-related extension to manage both Backend and Frontend users from the edit form of Backend/Frontend
groups. Easily assign users to groups or remove them from groups.


The members are stored in the user records, as usual. Backend groups are reserved to administrators; editors may
manage Frontend groups if they are allowed to modify Frontend users, see
[permissions](https://docs.typo3.org/p/causal/mr_usrgrpmgmt/main/en-us/Configuration/Index.html).

Compatible with TYPO3 12 LTS, 13 LTS and 14 LTS.


## Installation

```bash
composer require causal/mr_usrgrpmgmt
```

Without Composer, install the extension `mr_usrgrpmgmt` with the Extension Manager.

Read more in the [manual](https://docs.typo3.org/p/causal/mr_usrgrpmgmt/main/en-us/).
