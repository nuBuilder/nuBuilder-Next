#!/bin/bash
# Starts the database and both web servers again when they stopped (they do between two turns of a session).
. "$(dirname "$0")/common.sh"
start_servers
