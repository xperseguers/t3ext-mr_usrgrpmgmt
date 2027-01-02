.. include:: ../Includes.rst.txt
.. _configuration:

Configuration
=============

This extension provides configuration within Admin Tools > Settings:

.. image:: ../Images/configuration.png

This lets you easily activate the user management for ``be_groups`` and ``fe_groups`` individually.


.. _configuration-permissions:

Permissions
-----------

Members of Backend groups may only be managed by administrators.

Editors may manage the members of a Frontend group if they are allowed to modify
Frontend users, including their group membership. Otherwise the field is not
shown.
