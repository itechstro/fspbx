-- dnd_notify.lua
-- Usage from ESL:
--   luarun lua/dnd_notify.lua 100 devel.talk.cloudplay.cloud true
-- Publishes the FusionPBX dnd+ BLF lamp so subscribed phones update.

local ext = argv[1]
local domain = argv[2]
local enabled_arg = argv[3] or "false"

local enabled = (enabled_arg == "true" or enabled_arg == "1" or enabled_arg == "yes")

local function log(level, msg)
	freeswitch.consoleLog(level, "[dnd_notify] " .. msg .. "\n")
end

if not ext or not domain then
	log("ERR", "Missing args. Usage: luarun lua/dnd_notify.lua <ext> <domain> <true|false>")
	return
end

local blf = require "resources.functions.blf"
blf.dnd(enabled, ext, nil, domain)
log("NOTICE", string.format("Published dnd+%s@%s enabled=%s", ext, domain, tostring(enabled)))
