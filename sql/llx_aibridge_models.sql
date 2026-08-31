-- Copyright (C) 2026 Sergi Rodrigues <proyectos@imasdeweb.com>
--
-- This program is free software; you can redistribute it and/or modify
-- it under the terms of the GNU General Public License as published by
-- the Free Software Foundation; either version 3 of the License, or
-- (at your option) any later version.
--
-- This program is distributed in the hope that it will be useful,
-- but WITHOUT ANY WARRANTY; without even the implied warranty of
-- MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
-- GNU General Public License for more details.
--
-- You should have received a copy of the GNU General Public License
-- along with this program. If not, see <https://www.gnu.org/licenses/>.

CREATE TABLE IF NOT EXISTS llx_aibridge_models (
  rowid int(11) NOT NULL AUTO_INCREMENT,
  entity int(3) NOT NULL DEFAULT 1,
  fk_provider int(11) NOT NULL,
  model varchar(128) NOT NULL,
  type varchar(32) NOT NULL DEFAULT 'conversation',
  usable smallint NOT NULL DEFAULT 1,
  visible smallint NOT NULL DEFAULT 1,
  vision varchar(255) NOT NULL DEFAULT '',
  reasoning smallint NOT NULL DEFAULT 0,
  web_search smallint NOT NULL DEFAULT 0,
  context varchar(16) NOT NULL DEFAULT '',
  max_output varchar(16) NOT NULL DEFAULT '',
  price_in varchar(32) NOT NULL DEFAULT '',
  price_out varchar(32) NOT NULL DEFAULT '',
  endpoint varchar(255) NOT NULL DEFAULT '',
  caps_source varchar(8) NOT NULL DEFAULT 'auto',
  datec datetime DEFAULT NULL,
  tms timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (rowid),
  UNIQUE KEY uk_aibridge_models_model (entity, fk_provider, model)
) ENGINE=innodb;
