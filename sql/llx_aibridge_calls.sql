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

CREATE TABLE IF NOT EXISTS llx_aibridge_calls (
  rowid int(11) NOT NULL AUTO_INCREMENT,
  entity int(3) NOT NULL DEFAULT 1,
  ip varchar(128) DEFAULT NULL,
  fk_user int(8) NOT NULL DEFAULT 0,
  consumer varchar(32) NOT NULL DEFAULT 'aibridge',
  provider_code varchar(32) NOT NULL DEFAULT '',
  model varchar(128) NOT NULL DEFAULT '',
  endpoint varchar(255) DEFAULT NULL,
  ts1 int(11) NOT NULL DEFAULT 0,
  ts2 int(11) NOT NULL DEFAULT 0,
  ms int(8) NOT NULL DEFAULT 0,
  parameters text,
  response text,
  input_tokens int(11) NOT NULL DEFAULT 0,
  output_tokens int(11) NOT NULL DEFAULT 0,
  finish_reason varchar(32) NOT NULL DEFAULT '',
  PRIMARY KEY (rowid),
  KEY idx_aibridge_calls_entity_ts (entity, ts1)
) ENGINE=innodb;
