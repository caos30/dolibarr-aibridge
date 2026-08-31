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

CREATE TABLE IF NOT EXISTS llx_aibridge_providers (
  rowid int(11) NOT NULL AUTO_INCREMENT,
  entity int(3) NOT NULL DEFAULT 1,
  code varchar(32) NOT NULL,
  label varchar(64) NOT NULL,
  protocol varchar(32) NOT NULL DEFAULT 'openai_compatible',
  base_url varchar(255) NOT NULL DEFAULT '',
  url_get_key varchar(255) NOT NULL DEFAULT '',
  is_preset smallint NOT NULL DEFAULT 1,
  active smallint NOT NULL DEFAULT 0,
  def_model varchar(128) NOT NULL DEFAULT '',
  logo_format varchar(8) NOT NULL DEFAULT '',
  logo mediumtext NULL,
  datec datetime DEFAULT NULL,
  tms timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (rowid),
  UNIQUE KEY uk_aibridge_providers_code (entity, code)
) ENGINE=innodb;
