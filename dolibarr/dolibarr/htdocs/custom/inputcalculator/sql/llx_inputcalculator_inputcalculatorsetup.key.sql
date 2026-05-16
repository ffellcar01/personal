-- Copyright (C) 2025 SuperAdmin <a.weer.wolf@gmail.com>
--
-- This program is free software: you can redistribute it and/or modify
-- it under the terms of the GNU General Public License as published by
-- the Free Software Foundation, either version 3 of the License, or
-- (at your option) any later version.
--
-- This program is distributed in the hope that it will be useful,
-- but WITHOUT ANY WARRANTY; without even the implied warranty of
-- MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
-- GNU General Public License for more details.
--
-- You should have received a copy of the GNU General Public License
-- along with this program.  If not, see https://www.gnu.org/licenses/.


-- BEGIN MODULEBUILDER INDEXES
ALTER TABLE llx_inputcalculator_inputcalculatorsetup ADD INDEX idx_inputcalculator_inputcalculatorsetup_rowid (rowid);
ALTER TABLE llx_inputcalculator_inputcalculatorsetup ADD INDEX idx_inputcalculator_inputcalculatorsetup_ref (ref);
-- END MODULEBUILDER INDEXES

--ALTER TABLE llx_inputcalculator_inputcalculatorsetup ADD UNIQUE INDEX uk_inputcalculator_inputcalculatorsetup_fieldxy(fieldx, fieldy);

--ALTER TABLE llx_inputcalculator_inputcalculatorsetup ADD CONSTRAINT llx_inputcalculator_inputcalculatorsetup_fk_field FOREIGN KEY (fk_field) REFERENCES llx_inputcalculator_myotherobject(rowid);

