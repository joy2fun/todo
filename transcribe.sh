#!/bin/bash

set -euo pipefail

# 1. download audio files from remote server to local machine
# 2. transcribe audio files using macparakeet-cli
# 3. upload transcription files to remote server the same folder as the audio files, named as ${REMOTE_FOLDER}_transcript

WORK_DIR=/Volumes/usb1

if [[ $# -ne 1 ]]; then
    echo "Usage: $0 <remote_folder>" >&2
    exit 1
fi

REMOTE_FOLDER=$1
OUTPUT_DIR="${WORK_DIR}/${REMOTE_FOLDER}_transcript"

mkdir -p "${WORK_DIR}/${REMOTE_FOLDER}"
rsync -avP "n2:/opt/oplist/local/${REMOTE_FOLDER}/" "${WORK_DIR}/${REMOTE_FOLDER}/"

macparakeet-cli transcribe --speaker-detection off --language en --format json --mode clean "${WORK_DIR}/${REMOTE_FOLDER}" --output-dir "$OUTPUT_DIR"

rsync -avP "${OUTPUT_DIR}/." "n2:/opt/oplist/local/${REMOTE_FOLDER}_transcript"
ssh n2 "chmod -R 0775 '/opt/oplist/local/${REMOTE_FOLDER}_transcript'"
