FROM ruby:4.1-alpine@sha256:f349524e251e49b841eb3211f59a7d817d1c500be936c122f6b7f8bed66508da

RUN apk add --no-cache git build-base libffi-dev

RUN bundle version

COPY entrypoint.sh /

ENTRYPOINT ["/entrypoint.sh"]
