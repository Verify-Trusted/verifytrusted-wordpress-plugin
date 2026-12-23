#!/usr/bin/env bash
#
# Build the plugin as WordPress.org ships it.
#
# Usage: bash bin/build.sh [output directory]     (default: dist/)
#
# Writes verifytrusted/ and verifytrusted.zip, leaving out everything in .distignore.
# Stops when the bundled node list differs from the published one, after updating it to commit.
#
set -euo pipefail

SLUG="verifytrusted"
SOURCE_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
OUTPUT_DIR="${1:-${SOURCE_DIR}/dist}"
BUILD_DIR="${OUTPUT_DIR}/${SLUG}"
MAIN_FILE="${SOURCE_DIR}/${SLUG}.php"
NODE_LIST_FILE="${SOURCE_DIR}/data/verifytrusted-nodes.json"
NODE_LIST_URL="https://www.verifytrusted.com/.well-known/verifytrusted-nodes.json"

fail() {
	echo "ERROR: $1" >&2
	exit 1
}

for REQUIRED_COMMAND in curl jq rsync zip; do
	command -v "${REQUIRED_COMMAND}" >/dev/null || fail "${REQUIRED_COMMAND} is not installed"
done

HEADER_VERSION="$(grep -m1 -oP '^ \* Version:\s*\K\S+' "${MAIN_FILE}" || true)"
CONSTANT_VERSION="$(grep -m1 -oP "VTRUST_VERSION',\s*'\K[^']+" "${MAIN_FILE}" || true)"
[[ -n "${HEADER_VERSION}" ]] || fail "could not read the version from ${MAIN_FILE}"
[[ "${HEADER_VERSION}" == "${CONSTANT_VERSION}" ]] || fail "the header says ${HEADER_VERSION} but VTRUST_VERSION is ${CONSTANT_VERSION}"

PUBLISHED_NODES="$(curl -fsS --max-time 20 "${NODE_LIST_URL}" | jq .)" || fail "could not fetch ${NODE_LIST_URL}"
jq -e '.version == 1 and (.nodes | length > 0)' <<<"${PUBLISHED_NODES}" >/dev/null || fail "the published node list isn't one this plugin can read"

if [[ "${PUBLISHED_NODES}" != "$(jq . "${NODE_LIST_FILE}")" ]]; then
	printf '%s\n' "${PUBLISHED_NODES}" > "${NODE_LIST_FILE}"
	fail "the node list has changed. ${NODE_LIST_FILE} is updated: commit it, then build again"
fi

echo "Building ${SLUG} ${HEADER_VERSION} ..."

rm -rf "${BUILD_DIR}"
mkdir -p "${BUILD_DIR}"
rsync -a --delete --exclude-from="${SOURCE_DIR}/.distignore" "${SOURCE_DIR}/" "${BUILD_DIR}/"

(cd "${OUTPUT_DIR}" && rm -f "${SLUG}.zip" && zip -rq "${SLUG}.zip" "${SLUG}")

echo "Done: ${BUILD_DIR} and ${OUTPUT_DIR}/${SLUG}.zip"
echo "Contents:"
(cd "${BUILD_DIR}" && find . -type f | sed 's|^\./|  |' | sort)
