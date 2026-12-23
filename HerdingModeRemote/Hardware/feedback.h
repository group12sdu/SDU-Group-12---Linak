#ifndef FEEDBACK_H
#define FEEDBACK_H

namespace hardware{
    class Feedback{
        public:
            Feedback();
            ~Feedback() = default;

            static void Good();
            static void Bad();
    };
}

#endif