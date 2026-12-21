FROM ruby:3.4-alpine@sha256:9dcabcff41be1383e226da7504827406e535d3b694763881608240759dc68cdc

RUN apk add --no-cache git build-base libffi-dev

RUN bundle version

COPY entrypoint.sh /

ENTRYPOINT ["/entrypoint.sh"]
