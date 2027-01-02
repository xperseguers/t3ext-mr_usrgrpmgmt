.. include:: ../Includes.rst.txt
.. _configuration:

Configuration
=============


.. _configuration-extension:

Extension configuration
-----------------------

Open :guilabel:`System > Settings > Extension Configuration` (TYPO3 14) or
:guilabel:`Admin Tools > Settings > Extension Configuration` (TYPO3 12 and 13),
then `mr_usrgrpmgmt`.

.. confval:: be_groups
   :type: boolean
   :default: true

   Whether the members of Backend groups may be managed from the group.

.. confval:: fe_groups
   :type: boolean
   :default: true

   Whether the members of Frontend groups may be managed from the group.


.. _configuration-permissions:

Permissions
-----------

Members of Backend groups may only be managed by administrators.

Editors may manage the members of a Frontend group if, in addition to being
allowed to edit that group, they have the following rights in their Backend
user group:

*  :guilabel:`Tables (modify)`: Website User
*  :guilabel:`Allowed excludefields`: the field with the users of the Website
   Usergroup, and the group field of the Website User if TYPO3 lists it there

Otherwise the field is not shown. TYPO3 also checks the permissions of the
editor on each user record being changed: users stored on pages the editor
cannot edit are left untouched.
