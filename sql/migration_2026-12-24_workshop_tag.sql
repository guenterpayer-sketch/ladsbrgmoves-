-- Migration: optionaler Tag-Filter pro Workshop.
-- Wird (wenn ausgefüllt) als &tag=... an die NimbusCloud-Anmeldeadresse angehängt,
-- damit im Popup nicht alle Termine der NimbusCloud-Gruppe erscheinen. Leer = kein Filter.
-- Über phpMyAdmin einmalig ausführen. Vor dem Deploy des zugehörigen Codes einspielen.

ALTER TABLE workshops ADD COLUMN nimbus_tag VARCHAR(20) NOT NULL DEFAULT '' AFTER nimbus_online_id;
